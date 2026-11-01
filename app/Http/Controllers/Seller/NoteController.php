<?php

namespace App\Http\Controllers\Seller;

use App\Enums\NoteType as EnumsNoteType;
use App\Models\Note;
use App\Models\NoteTranslation;
use Illuminate\Http\Request;
use Redirect;
use Validator;
use Inertia\Inertia;

class NoteController extends Controller
{
    public function __construct() {
        $this->note_rules = [
            'description' => ['required','max:900'],
        ];

        $this->note_messages = [
            'description.required' => translate('Note description is required'),
            'description.max'  => translate('Max 900 character'),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $sort_search =null;
        $notes =  Note::where('user_id', auth()->id())
                        ->orWhere(function ($query){
                            $query->where('user_id', get_admin()->id)
                            ->where('seller_access', 1);
                        });
        if ($request->has('search')){
            $sort_search = $request->search;
            $notes = $notes->where('description', 'like', '%'.$sort_search.'%');
        }
        $notes = $notes->with('user.shop')->orderBy('created_at','desc')->paginate(10);
        return Inertia::render('Seller/Notes/Index', [
            'pageTitle' => translate('All Notes'), 'search' => $sort_search, 'canAdd' => (bool) get_setting('seller_can_add_note'),
            'notes' => $notes->getCollection()->map(fn ($note) => [
                'id' => $note->id, 'owner' => $note->user_id == auth()->id() ? ($note->user?->shop?->name ?? $note->user?->name ?? '') : get_setting('site_name'),
                'type' => translate($note->note_type), 'description' => $note->getTranslation('description'), 'owned' => (int) $note->user_id === (int) auth()->id(),
                'viewUrl' => route('get-single-note', $note->id), 'editUrl' => route('seller.note.edit', ['id' => $note->id, 'lang' => env('DEFAULT_LANGUAGE')]),
                'deleteUrl' => route('seller.note.delete', $note->id),
            ])->values(),
            'pagination' => ['currentPage' => $notes->currentPage(), 'lastPage' => $notes->lastPage(), 'links' => collect($notes->linkCollection())->map(fn ($link) => ['url' => $link['url'], 'label' => html_entity_decode(strip_tags($link['label'])), 'active' => $link['active']])->values()],
            'routes' => ['index' => route('seller.note.index'), 'create' => route('seller.note.create')],
            'labels' => array_map(fn ($label) => translate($label), ['search' => 'Search', 'notes' => 'Notes', 'user' => 'User', 'type' => 'Type', 'description' => 'Description', 'options' => 'Options', 'add' => 'Add New Note', 'view' => 'Note Description', 'edit' => 'Edit', 'delete' => 'Delete', 'deleteConfirm' => 'Delete this note?', 'close' => 'Close', 'empty' => 'No notes found.', 'pagination' => 'Note pages', 'previous' => 'Previous', 'next' => 'Next']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        if(!get_setting('seller_can_add_note')){
            flash(translate('The seller does not have permissions to add a note'))->error();
            return redirect()->route('seller.note.index');
        }
        return Inertia::render('Seller/Notes/Form', $this->formProps('create'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (!get_setting('seller_can_add_note')) {
            abort(403);
        }
        $rules      = $this->note_rules;
        $messages   = $this->note_messages;
        $validator  = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            flash(translate('Sorry! Something went wrong'))->error();
            return Redirect::back()->withErrors($validator);
        }

        $note = new Note();
        $note->user_id = auth()->id();
        $note->note_type = $request->note_type;
        $note->description = $request->description;
        $note->save();

        $note_translation = NoteTranslation::firstOrNew(['lang' => env('DEFAULT_LANGUAGE'), 'note_id' => $note->id]);
        $note_translation->description = $request->description;
        $note_translation->save();

        flash(translate('Note has been created successfully!'))->success();
        return redirect()->route('seller.note.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, $id)
    {
        $lang = $request->input('lang', env('DEFAULT_LANGUAGE'));
        $note = Note::where('user_id', auth()->id())->findOrFail($id);
        return Inertia::render('Seller/Notes/Form', $this->formProps('edit', $note, $lang));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $rules      = $this->note_rules;
        $messages   = $this->note_messages;
        $validator  = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            flash(translate('Sorry! Something went wrong'))->error();
            return Redirect::back()->withErrors($validator);
        }
        
        $note = Note::where('user_id', auth()->id())->findOrFail($id);
        $note->note_type = $request->note_type;
        if($request->lang == env("DEFAULT_LANGUAGE")){
            $note->description = $request->description;
        }
        $note->save();

        $note_translation = NoteTranslation::firstOrNew(['lang' => $request->lang, 'note_id' => $note->id]);
        $note_translation->description = $request->description;
        $note_translation->save();

        flash(translate('Note has been updated successfully!'))->success();
        return back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Note $note)
    {   
        $note = Note::where('user_id', auth()->id())->findOrFail($note->id);
        $note->note_translations()->delete();
        $note->delete();
        flash(translate('Note has been deleted successfully!'))->success();
        return back();
    }

    private function formProps(string $mode, ?Note $note = null, ?string $lang = null): array
    {
        $lang = $lang ?: env('DEFAULT_LANGUAGE');
        $types = collect(EnumsNoteType::cases())->map(fn ($type) => ['value' => $type->value, 'label' => translate($type->name)])->values();
        $props = [
            'mode' => $mode, 'pageTitle' => translate('Note Information'), 'types' => $types, 'lang' => $lang,
            'languages' => collect(get_all_active_language())->map(fn ($language) => ['code' => $language->code, 'name' => $language->name])->values(),
            'record' => $note ? ['id' => $note->id, 'type' => $note->note_type, 'description' => $note->getTranslation('description', $lang)] : ['type' => 'refund', 'description' => ''],
            'routes' => ['store' => route('seller.note.store'), 'update' => $note ? route('seller.note.update', $note->id) : '', 'edit' => $note ? route('seller.note.edit', $note->id) : '', 'index' => route('seller.note.index')],
            'labels' => array_map(fn ($label) => translate($label), ['type' => 'Type', 'description' => 'Description', 'max' => 'Max 900 Character', 'save' => 'Save', 'cancel' => 'Cancel', 'translatable' => 'Translatable', 'error' => 'Sorry! Something went wrong']),
        ];
        return $props;
    }
}
