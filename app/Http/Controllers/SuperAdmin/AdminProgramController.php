<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\User;
use App\Services\ImageOptimizationService;
use App\Support\ProgramTheme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class AdminProgramController extends Controller
{
    public function index()
    {
        $programs = Program::with('managers')->latest()->get();
        $adminPrograms = User::role('Admin Program')
            ->whereRaw('LOWER(email) LIKE ?', ['%' . User::OFFICIAL_ADMIN_DOMAIN])
            ->orderBy('name')
            ->get();
        return view('superadmin.programs.index', compact('programs', 'adminPrograms'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateRequest($request);

        DB::transaction(function () use ($request, $validated) {
            $data = $validated;
            $data['theme_color'] = ProgramTheme::sanitize($request->input('theme_color'));
            if ($request->hasFile('logo')) $data['logo_path'] = ImageOptimizationService::storeOptimizedLogo($request->file('logo'), 'programs/logos');
            if ($request->hasFile('banner')) $data['banner_path'] = ImageOptimizationService::storeOptimizedBanner($request->file('banner'), 'programs/banners', 1200);

            // Handle Pinned Program (Only 1 allowed)
            $data['is_pinned'] = $request->input('is_pinned', '0') === '1';
            if ($data['is_pinned']) {
                Program::query()->update(['is_pinned' => false]);
            }

            $program = Program::create($data);
            $program->managers()->attach($request->selected_admin_id);
        });

        return redirect()->back()->with('success', 'Program berhasil diterbitkan!');
    }

    public function update(Request $request, $id)
{
    $program = Program::findOrFail($id);

    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'quota' => 'required|numeric|min:1',
        'start_date' => 'required|date',
        'end_date' => 'required|date|after_or_equal:start_date',
        'status' => 'required|in:draft,published',
        'logo' => 'nullable|image|max:2048',
        'banner' => 'nullable|image|max:3072',
        'theme_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        'selected_admin_id' => [
            'required',
            'exists:users,id',
            function ($attribute, $value, $fail) {
                $selectedAdmin = User::find($value);
                if (!$selectedAdmin || !$selectedAdmin->hasRole('Admin Program') || !User::isOfficialAdminEmail($selectedAdmin->email)) {
                    $fail('Admin Pelaksana (PJ) wajib akun Admin Program berdomain resmi @instituthijauindonesia.or.id.');
                }
            },
        ],
        'is_pinned' => 'nullable|in:0,1',
    ]);

    DB::transaction(function () use ($request, $program, $validated) {
        $data = $validated;
        if ($request->filled('theme_color')) {
            $data['theme_color'] = ProgramTheme::sanitize($request->input('theme_color'));
        }

        // Handle File Update
        if ($request->hasFile('logo')) {
            ImageOptimizationService::deleteWithVariants($program->logo_path);
            $data['logo_path'] = ImageOptimizationService::storeOptimizedLogo($request->file('logo'), 'programs/logos');
        }

        if ($request->hasFile('banner')) {
            ImageOptimizationService::deleteWithVariants($program->banner_path);
            $data['banner_path'] = ImageOptimizationService::storeOptimizedBanner($request->file('banner'), 'programs/banners', 1200);
        }

        // Handle Pinned Program (Only 1 allowed)
        $data['is_pinned'] = $request->input('is_pinned', '0') === '1';
        if ($data['is_pinned']) {
            Program::where('id', '!=', $program->id)->update(['is_pinned' => false]);
        }

        $program->update($data);
        $program->managers()->sync([$validated['selected_admin_id']]);
    });

    return redirect()->route('superadmin.programs.index')->with('success', 'Program berhasil diperbarui.');
}

    public function destroy($id)
    {
        $program = Program::findOrFail($id);
        ImageOptimizationService::deleteWithVariants($program->banner_path);
        ImageOptimizationService::deleteWithVariants($program->logo_path);
        $program->delete();

        return redirect()->back()->with('success', 'Program berhasil dihapus.');
    }

    public function togglePin($id)
    {
        $program = Program::findOrFail($id);
        $newStatus = !$program->is_pinned;

        if ($newStatus) {
            Program::where('id', '!=', $id)->update(['is_pinned' => false]);
        }

        $program->update(['is_pinned' => $newStatus]);

        return redirect()->back()->with('success', 'Status pin beranda berhasil diperbarui.');
    }

    private function validateRequest(Request $request, $id = null)
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'quota' => 'required|numeric|min:1',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'required|in:draft,published',
            'logo' => 'nullable|image|max:2048',
            'banner' => 'nullable|image|max:3072',
            'theme_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'selected_admin_id' => [
            'required',
            'exists:users,id',
            function ($attribute, $value, $fail) {
                $selectedAdmin = User::find($value);
                if (!$selectedAdmin || !$selectedAdmin->hasRole('Admin Program') || !User::isOfficialAdminEmail($selectedAdmin->email)) {
                    $fail('Admin Pelaksana (PJ) wajib akun Admin Program berdomain resmi @instituthijauindonesia.or.id.');
                }
            },
        ],
            'is_pinned' => 'nullable|in:0,1',
        ]);
    }
}
