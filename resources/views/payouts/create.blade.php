<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Payout - FIB Demo</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark py-3">
    <div class="container">
        <span class="navbar-brand">FIB Demo | Admin</span>
        <span class="badge bg-warning text-dark">STAGING</span>
    </div>
</nav>

<div class="container py-5" style="max-width: 650px;">
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h2 class="fw-bold">Send Money</h2>
            <p class="text-muted">
                Transfer test funds to a FIB customer.
            </p>

            @if($errors->any())
                <div class="alert alert-danger">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('payouts.store') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Recipient IBAN</label>
                    <input type="text"
                           name="target_iban"
                           class="form-control"
                           maxlength="23"
                           value="{{ old('target_iban') }}"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Amount (IQD)</label>
                    <input type="number"
                           name="amount"
                           class="form-control"
                           min="1"
                           max="10000000"
                           value="{{ old('amount', 1000) }}"
                           required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Description</label>
                    <textarea name="description"
                              class="form-control"
                              maxlength="255"
                              rows="3"
                              required>{{ old('description', 'Demo customer payout') }}</textarea>
                </div>

                <button class="btn btn-primary w-100">
                    Review Payout
                </button>
            </form>
        </div>
    </div>
</div>

</body>
</html>
