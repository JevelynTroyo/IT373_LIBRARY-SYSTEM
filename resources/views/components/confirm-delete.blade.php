<form id="{{ $formId() }}" method="POST" action="{{ $action }}" class="{{ $formClass }}">
    @csrf
    @method('DELETE')
</form>
<button type="button"
    class="js-confirm-delete {{ $buttonClass }}"
    data-delete-form="{{ $formId() }}"
    data-delete-title="{{ $title }}"
    data-delete-type="{{ $itemType }}">
    {{ $buttonText }}
</button>
