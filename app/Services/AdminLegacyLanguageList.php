<?php

namespace App\Services;

use App\Models\Language;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class AdminLegacyLanguageList
{
    public function paginate(Request $request): LengthAwarePaginator
    {
        $query = Language::query()->orderBy('name');

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%');
            });
        }

        return $query->paginate(15)->withQueryString();
    }

    public function mapPage(LengthAwarePaginator $page, string $defaultLanguageCode): array
    {
        return [
            'data' => collect($page->items())->map(fn (Language $language): array => [
                'id' => (int) $language->id,
                'name' => (string) $language->name,
                'code' => (string) $language->code,
                'appLangCode' => (string) $language->app_lang_code,
                'rtl' => (int) $language->rtl === 1,
                'status' => (int) $language->status === 1,
                'isDefault' => $defaultLanguageCode !== '' && $defaultLanguageCode === (string) $language->code,
                'translationUrl' => route('languages.show', $language->id),
                'editUrl' => route('languages.edit', $language->id),
            ])->all(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ];
    }
}