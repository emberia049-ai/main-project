<div class="form-group">
    <label for="{{ $fieldId ?? 'support-files' }}">Private attachments</label>
    <input id="{{ $fieldId ?? 'support-files' }}" type="file" name="support_files[]" class="form-control" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.txt" aria-describedby="{{ $fieldId ?? 'support-files' }}-help">
    <small id="{{ $fieldId ?? 'support-files' }}-help">Up to 5 files, 10 MB each. Images, PDF or text. Files are available to you and authorized support staff.</small>
    @error('support_files')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
    @error('support_files.*')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
</div>
