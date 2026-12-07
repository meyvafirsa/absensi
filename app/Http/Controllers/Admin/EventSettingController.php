<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EventSettingRequest;
use App\Models\EventSetting;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class EventSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'setting' => EventSetting::current(),
        ]);
    }

    public function update(EventSettingRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $setting = EventSetting::current();
        $validated = $request->validated();

        $fields = [
            'event_name', 'organizer', 'event_date', 'event_location', 'description',
            'website_url', 'contact_email', 'contact_phone', 'letter_prefix',
        ];
        $before = $setting->only($fields);

        $images = [
            'logo' => ['column' => 'logo_path', 'remove' => 'remove_logo'],
            'logo_left' => ['column' => 'logo_left_path', 'remove' => 'remove_logo_left'],
            'logo_right' => ['column' => 'logo_right_path', 'remove' => 'remove_logo_right'],
        ];

        foreach ($images as $input => $config) {
            unset($validated[$input], $validated[$config['remove']]);
        }

        $oldPaths = [];
        $newPaths = [];

        try {
            foreach ($images as $input => $config) {
                $column = $config['column'];
                $oldPaths[$column] = $setting->{$column};

                if ($request->hasFile($input)) {
                    $path = $request->file($input)->store('branding', 'public');

                    if ($path === false) {
                        throw new RuntimeException('Logo gagal disimpan.');
                    }

                    $validated[$column] = $path;
                    $newPaths[$column] = $path;
                } elseif ($request->boolean($config['remove'])) {
                    $validated[$column] = null;
                }
            }
        } catch (Throwable $exception) {
            $this->deleteFiles($newPaths);
            report($exception);

            return back()
                ->withInput()
                ->with('error', 'Logo gagal diunggah. Silakan coba lagi.');
        }

        try {
            $setting->update($validated);
        } catch (Throwable $exception) {
            $this->deleteFiles($newPaths);
            report($exception);

            return back()
                ->withInput()
                ->with('error', 'Pengaturan acara gagal disimpan. Silakan coba lagi.');
        }

        foreach ($oldPaths as $column => $oldPath) {
            if ($oldPath && $oldPath !== $setting->{$column}) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        $logger->log(
            'settings.updated',
            'Memperbarui pengaturan acara.',
            $setting,
            [
                'changes' => $logger->diff($before, $setting->only($fields), $fields),
                'logo_changed' => isset($newPaths['logo_path']) || $request->boolean('remove_logo'),
                'letterhead_logos_changed' => array_keys(array_filter([
                    'logo_left_path' => isset($newPaths['logo_left_path']) || $request->boolean('remove_logo_left'),
                    'logo_right_path' => isset($newPaths['logo_right_path']) || $request->boolean('remove_logo_right'),
                ])),
            ]
        );

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Pengaturan acara berhasil diperbarui.');
    }

    /**
     * @param  array<string, string>  $paths
     */
    private function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            Storage::disk('public')->delete($path);
        }
    }
}
