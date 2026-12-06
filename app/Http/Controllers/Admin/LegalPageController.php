<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LegalPages;
use App\Support\Settings;
use Illuminate\Http\Request;

/**
 * add/update by tanmay das 06-11-26: admin -> Legal Pages. Heading + content of the Privacy Policy,
 * Terms & Conditions and Cookie Policy popups on the homepage footer.
 */
class LegalPageController extends Controller
{
    public function index(Request $request)
    {
        $tab = array_key_exists($request->query('tab'), LegalPages::PAGES) ? $request->query('tab') : 'privacy';

        return view('admin.legal_pages.index', [
            'pages' => LegalPages::all(),
            'tab'   => $tab,
        ]);
    }

    public function update(Request $request, string $page)
    {
        abort_unless(array_key_exists($page, LegalPages::PAGES), 404);

        $data = $request->validateWithBag($page, [
            'title'   => ['required', 'string', 'max:' . LegalPages::TITLE_MAX],
            'content' => ['required', 'string', 'max:' . LegalPages::CONTENT_MAX],
        ], [], [
            'title'   => 'heading',
            'content' => 'content',
        ]);

        $title = trim($data['title']);
        $content = trim(str_replace(["\r\n", "\r"], "\n", $data['content']));
        $current = LegalPages::get($page);

        $save = [
            LegalPages::settingKey($page, 'title')   => $title,
            LegalPages::settingKey($page, 'content') => $content,
        ];
        if ($current['title'] !== $title || $current['content'] !== $content || !$current['updated_at']) {
            $save[LegalPages::settingKey($page, 'updated_at')] = now()->toDateString();
        }
        Settings::put($save);

        return redirect()->route('admin.legal-pages.index', ['tab' => $page])
            ->with('success', $title . ' saved.');
    }
}
