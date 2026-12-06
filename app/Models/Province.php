<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Province extends Model
{
    // add/update by tanmay das 15-08-26: only the lease form label columns are mass-assignable.
    // id/country_id/name/code are seeded reference data and stay guarded, so this doesn't
    // widen anything that was previously blocked.
    // add/update by tanmay das 17-08-26: renamed orea_form_* -> lease_form_*
    protected $fillable = [
        'lease_form_card_label',
        'lease_form_1_label',
        'lease_form_2_label',
        // add/update by tanmay das 17-08-26: uploaded blank form templates, one per form slot
        // (public-relative paths)
        'lease_form_1_file',
        'lease_form_2_file',
    ];

    // This table is reference data loaded from the SQL dump -- it has no created_at/updated_at.
    public $timestamps = false;

    /**
     * Labels for the tenancy-forms upload card, resolved from a province.
     *
     * `properties.property_state` is free text, not an FK -- real rows hold values like
     * 'Ontario', 'Québec' and 'Alberta' -- so the lookup normalises accents, punctuation and
     * case before comparing against both `name` and `code`. Falls back to province-neutral
     * wording when the province is unknown or its labels haven't been filled in yet (e.g.
     * Nunavut), because the two uploads are required server-side and the card must still render.
     *
     * `form_2_enabled` says whether the province actually collects a SECOND form: only when its
     * `lease_form_2_label` is filled in (today, Ontario alone). Everywhere else the apply page
     * hides that upload and stops requiring it. `form_2` still carries fallback wording so a
     * document already on file can be labelled even after the province's label is cleared.
     *
     * `form_1_file` / `form_2_file` are the blank form templates an admin uploaded for the
     * province -- one per form slot, public-relative paths, null when nothing is on file. Pass
     * them through {@see static::leaseFormUrl()} to build a browser-safe URL.
     *
     * add/update by tanmay das 15-08-26, form_2_enabled added 17-08-26, form_*_file added 17-08-26
     *
     * @return array{card: string, form_1: string, form_2: string, form_2_enabled: bool, form_1_file: ?string, form_2_file: ?string}
     */
    public static function formLabelsFor(?string $state): array
    {
        $defaults = [
            'card'           => 'Tenancy Forms',
            'form_1'         => 'Agreement to Lease',
            'form_2'         => 'Rental Application Form',
            'form_2_enabled' => false,
            'form_1_file'    => null,
            'form_2_file'    => null,
        ];

        $needle = static::normalizeName($state);

        if ($needle === '') {
            return $defaults;
        }

        $province = static::query()
            ->get([
                'name', 'code',
                'lease_form_card_label', 'lease_form_1_label', 'lease_form_2_label',
                // add/update by tanmay das 17-08-26
                'lease_form_1_file', 'lease_form_2_file',
            ])
            ->first(function ($p) use ($needle) {
                return static::normalizeName($p->name) === $needle
                    || static::normalizeName($p->code) === $needle;
            });

        if (! $province) {
            return $defaults;
        }

        return [
            'card'           => $province->lease_form_card_label ?: $defaults['card'],
            'form_1'         => $province->lease_form_1_label ?: $defaults['form_1'],
            'form_2'         => $province->lease_form_2_label ?: $defaults['form_2'],
            'form_2_enabled' => trim((string) $province->lease_form_2_label) !== '',
            // add/update by tanmay das 17-08-26
            'form_1_file'    => $province->lease_form_1_file ?: null,
            'form_2_file'    => $province->lease_form_2_file ?: null,
        ];
    }

    /**
     * Public URL for a stored lease-form path, or null when nothing is on file.
     *
     * The stored value is relative to public/ (`leasing_forms/<file>`), and this project builds
     * asset URLs WITH the `public/` prefix -- `asset('public/'.$path)`, the same way
     * admin/banners/index.blade.php renders `banners.image_path` and the way every vendored
     * AdminLTE asset is referenced. Dropping the prefix 404s under the XAMPP setup.
     *
     * Each path segment is rawurlencode'd so a filename holding a character that is legal but
     * awkward unescaped still resolves; the upload sanitiser keeps new names to [A-Za-z0-9_-],
     * so this now only matters for legacy or hand-inserted values.
     *
     * add/update by tanmay das 17-08-26
     */
    public static function leaseFormUrl(?string $path): ?string
    {
        $path = trim((string) $path, " \t\n\r\0\x0B/");

        if ($path === '') {
            return null;
        }

        return asset('public/'.implode('/', array_map('rawurlencode', explode('/', $path))));
    }

    /**
     * Whether the stored file actually exists under public/ -- shown as a warning on the admin
     * "Leasing Forms" tab so a path pointing at a deleted file doesn't look healthy.
     *
     * add/update by tanmay das 17-08-26
     */
    public static function leaseFormExists(?string $path): bool
    {
        $path = trim((string) $path, " \t\n\r\0\x0B/");

        return $path !== '' && is_file(public_path($path));
    }

    /**
     * 'Québec' -> 'quebec', 'Newfoundland & Labrador' -> 'newfoundlandandlabrador'.
     * Accents are mapped explicitly rather than via iconv//TRANSLIT, which is unreliable
     * on Windows. add/update by tanmay das 15-08-26
     */
    private static function normalizeName(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        $value = str_ireplace('&', 'and', $value);
        $value = strtr($value, [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n',
            'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ä' => 'A',
            'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I',
            'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Ö' => 'O',
            'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
            'Ç' => 'C', 'Ñ' => 'N',
        ]);

        return strtolower(preg_replace('/[^a-z]/i', '', $value));
    }
}
