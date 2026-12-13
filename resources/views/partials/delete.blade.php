{{-- Bouton supprimer : $action, $message --}}
<form method="POST" action="{{ $action }}" class="inline" onsubmit="return confirm(@js($message ?? 'Confirmer la suppression ?'))">
    @csrf @method('DELETE')
    <button class="btn btn-sm btn-icon btn-danger" title="Supprimer"><x-icon name="trash"/></button>
</form>
