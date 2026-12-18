<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UrlRedirect;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UrlRedirectController extends Controller
{
    public function index(): View
    {
        return view('admin.redirects.index', [
            'redirects' => UrlRedirect::query()->latest()->get(),
            'statusCodes' => UrlRedirect::STATUS_CODES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        UrlRedirect::create($this->validateRedirect($request));

        return redirect()->route('admin.redirects.index')
            ->with('success', 'Redirect created successfully.');
    }

    public function update(Request $request, UrlRedirect $redirect): RedirectResponse
    {
        $redirect->update($this->validateRedirect($request, $redirect));

        return redirect()->route('admin.redirects.index')
            ->with('success', 'Redirect updated successfully.');
    }

    public function destroy(UrlRedirect $redirect): RedirectResponse
    {
        $redirect->delete();

        return redirect()->route('admin.redirects.index')
            ->with('success', 'Redirect deleted.');
    }

    public function toggleActive(UrlRedirect $redirect): RedirectResponse
    {
        $redirect->update(['is_active' => ! $redirect->is_active]);

        return back()->with('success', 'Redirect status updated.');
    }

    /**
     * @return array{from_path: string, to_url: string, status_code: int, is_active: bool}
     */
    private function validateRedirect(Request $request, ?UrlRedirect $redirect = null): array
    {
        $request->merge([
            'from_path' => UrlRedirect::normalizePath((string) $request->input('from_path', '')),
            'to_url' => trim((string) $request->input('to_url', '')),
        ]);

        $validated = $request->validate([
            'from_path' => [
                'required',
                'string',
                'max:500',
                Rule::notIn(['/']),
                Rule::unique('url_redirects', 'from_path')->ignore($redirect),
                function (string $attribute, string $value, Closure $fail): void {
                    if ($value === '/admin' || str_starts_with($value, '/admin/')) {
                        $fail('Admin URLs cannot be redirected.');
                    }
                },
            ],
            'to_url' => [
                'required',
                'string',
                'max:2048',
                function (string $attribute, string $value, Closure $fail) use ($request): void {
                    $isRelativePath = str_starts_with($value, '/') && ! str_starts_with($value, '//');
                    $isAbsoluteUrl = filter_var($value, FILTER_VALIDATE_URL) !== false
                        && in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true);

                    if (! $isRelativePath && ! $isAbsoluteUrl) {
                        $fail('The To URL must start with "/" or be a full http(s) URL.');

                        return;
                    }

                    $destinationHost = parse_url($value, PHP_URL_HOST);
                    $isSameSite = $destinationHost === null || $destinationHost === $request->getHost();

                    if ($isSameSite && UrlRedirect::normalizePath($value) === $request->input('from_path')) {
                        $fail('The To URL cannot be the same as the From URL.');
                    }
                },
            ],
            'status_code' => ['required', 'integer', Rule::in(array_keys(UrlRedirect::STATUS_CODES))],
            'is_active' => ['boolean'],
        ], [
            'from_path.not_in' => 'The homepage cannot be redirected.',
            'from_path.unique' => 'A redirect for this From URL already exists.',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
