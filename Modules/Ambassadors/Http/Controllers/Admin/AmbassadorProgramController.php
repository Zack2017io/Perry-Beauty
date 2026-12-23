<?php

namespace Modules\Ambassadors\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Ambassadors\Http\Requests\AmbassadorProgramRequest;
use Modules\Ambassadors\Models\AmbassadorAsset;
use Modules\Ambassadors\Services\AmbassadorProgram;
use Modules\Core\Services\Notify;

class AmbassadorProgramController
{
    public function __construct(private readonly AmbassadorProgram $program) {}

    public function edit(): Response
    {
        return Inertia::render('admin/ambassadors/Program', [
            'program' => $this->program->rules(),
            'assets' => AmbassadorAsset::query()->latest('id')->get(['id', 'name']),
        ]);
    }

    public function update(AmbassadorProgramRequest $request): RedirectResponse
    {
        $this->program->update($request->program());
        Notify::success('The ambassador program was saved.');

        return to_route('admin.ambassadors.program');
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100', 'regex:#^[^/\\\\]+$#'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,mp4,mov,pdf,zip', 'max:20480'],
        ], ['name.regex' => 'Leave out slashes.']);

        AmbassadorAsset::query()->create([
            'name' => $request->input('name'),
            'path' => $request->file('file')->store('ambassador-assets', 'local') ?: throw new \RuntimeException('Could not save the file.'),
        ]);
        Notify::success('The file was added.');

        return to_route('admin.ambassadors.program');
    }

    public function destroyAsset(AmbassadorAsset $asset): RedirectResponse
    {
        $asset->delete();
        Storage::disk('local')->delete($asset->path);
        Notify::success("{$asset->name} was deleted.");

        return to_route('admin.ambassadors.program');
    }
}
