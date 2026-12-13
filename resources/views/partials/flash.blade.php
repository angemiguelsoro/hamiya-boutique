@if (session('success'))
    <div class="flash flash-success"><x-icon name="check"/> {{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="flash flash-error"><x-icon name="alert"/> {{ session('error') }}</div>
@endif
@if ($errors->any() && ! isset($hideErrorSummary))
    <div class="flash flash-error"><x-icon name="alert"/> Veuillez corriger les erreurs du formulaire.</div>
@endif
