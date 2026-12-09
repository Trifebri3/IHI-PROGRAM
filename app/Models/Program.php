<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\ProgramStage;
use App\Models\ProgramBiodataSchema;
use App\Support\ProgramTheme;

class Program extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'banner_path',
        'logo_path',
        'theme_color',
        'quota',
        'start_date',
        'end_date',
        'status',
        'is_open', // Ditambahkan agar kolom baru bisa di-update lewat Eloquent Laravel
        'is_pinned',
        'score_schema',
        'total_hours',
        'program_certificate_template',
        'gtu_email',
        'piagam_template_id',
        'piagam_public_settings'
    ];

    protected $casts = [
        'score_schema' => 'array',
        'piagam_public_settings' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_open' => 'boolean', // Ditambahkan agar otomatis dikonversi jadi true/false di Laravel
        'is_pinned' => 'boolean'
    ];

    // Otomatis buat slug saat nama program diisi
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($program) {
            if (empty($program->slug)) {
                $program->slug = Str::slug($program->name) . '-' . Str::random(5);
            }
        });
    }

    /**
     * Cache ringan per-request untuk mencegah N+1 saat membangun slug publik yang bersih.
     */
    protected static ?array $publicSlugCache = null;

    public static function clearPublicSlugCache(): void
    {
        static::$publicSlugCache = null;
    }

    /**
     * Slug publik yang rapi berbasis nama program (tanpa ID angka / kode acak jika unik).
     */
    public function getPublicSlugAttribute(): string
    {
        if (static::$publicSlugCache === null) {
            $all = static::query()->select(['id', 'name', 'slug'])->orderBy('id')->get();
            $counts = [];
            foreach ($all as $item) {
                $base = Str::slug((string) $item->name);
                if ($base !== '') {
                    $counts[$base] = ($counts[$base] ?? 0) + 1;
                }
            }

            $map = [];
            foreach ($all as $item) {
                $base = Str::slug((string) $item->name);
                if ($base !== '' && ($counts[$base] ?? 0) === 1) {
                    $map[$item->id] = $base;
                } elseif (!empty($item->slug)) {
                    $map[$item->id] = (string) $item->slug;
                } else {
                    $map[$item->id] = ($base !== '' ? $base . '-' : 'program-') . $item->id;
                }
            }
            static::$publicSlugCache = $map;
        }

        if (isset(static::$publicSlugCache[$this->id])) {
            return static::$publicSlugCache[$this->id];
        }

        $base = Str::slug((string) $this->name);
        return $base !== '' ? $base : (string) ($this->slug ?: $this->id);
    }

    /**
     * Cari program berdasarkan slug bersih nama program, kolom slug DB, atau fallback ID lama.
     */
    public static function resolveBySlugOrId(string $identifier): ?self
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }

        // 1. Cocokkan langsung ke kolom slug DB
        $bySlug = static::where('slug', $identifier)->first();
        if ($bySlug) {
            return $bySlug;
        }

        // 2. Cocokkan ke slug bersih dari nama program (contoh: civic-education-batch-ii)
        $normalized = Str::slug($identifier);
        if ($normalized !== '') {
            $matchedId = static::query()
                ->select(['id', 'name'])
                ->orderBy('id')
                ->get()
                ->first(fn ($item) => Str::slug((string) $item->name) === $normalized)
                ?->id;

            if ($matchedId) {
                return static::find($matchedId);
            }
        }

        // 3. Fallback link lama berbasis angka ID
        if (ctype_digit($identifier)) {
            return static::find((int) $identifier);
        }

        return null;
    }

    public function getResolvedThemeColorAttribute(): string
    {
        return ProgramTheme::sanitize($this->theme_color);
    }

    public function getThemePaletteAttribute(): array
    {
        return ProgramTheme::palette($this->theme_color);
    }

    // Relasi ke Admin Program yang mengelola program ini
    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'program_manager');
    }

    /**
     * Hubungan ke model Stage (Tahapan)
     */
    public function stages(): HasMany
    {
        return $this->hasMany(ProgramStage::class);
    }

    /**
     * Hubungan ke model BiodataSchema (Form Biodata Wajib)
     */
    public function biodataSchemas(): HasMany
    {
        return $this->hasMany(ProgramBiodataSchema::class);
    }

    /**
     * Hubungan ke model GtuConsultation (Konsultasi GTU)
     */
    public function gtuConsultations(): HasMany
    {
        return $this->hasMany(GtuConsultation::class);
    }

    /**
     * Hubungan ke model Registration (Pendaftaran)
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }    public function piagamTemplate() {
        return $this->belongsTo(PiagamTemplate::class, 'piagam_template_id');
    }
}
