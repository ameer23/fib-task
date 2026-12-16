<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payout Details - FIB Demo</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5" style="max-width: 650px;">

    <a href="{{ route('payouts.create') }}"
       class="text-decoration-none">
        ← New Payout
    </a>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body p-4">
            <h2 class="fw-bold mb-2">Payout Details</h2>

            <p class="text-muted">
                Reference: {{ $payout->reference }}
            </p>

            @if(session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-warning">
                    {{ session('error') }}
                </div>
            @endif

            <div class="mb-3">
                <div class="text-muted small">Recipient IBAN</div>
                <strong>{{ $payout->target_iban }}</strong>
            </div>

            <div class="mb-3">
                <div class="text-muted small">Amount</div>
                <h3 class="fw-bold">
                    {{ number_format($payout->amount) }} IQD
                </h3>
            </div>

            <div class="mb-3">
                <div class="text-muted small">Description</div>
                <div>{{ $payout->description }}</div>
            </div>

            <hr>

            <div class="mb-3">
                <div class="text-muted small">Status</div>
                <span class="badge bg-secondary">
                    {{ $payout->status }}
                </span>
            </div>

            @if($payout->fib_payout_id)
                <div class="mb-3">
                    <div class="text-muted small">FIB Payout ID</div>
                    <code>{{ $payout->fib_payout_id }}</code>
                </div>
            @endif

            @if($payout->status === 'REVIEW')
                <div class="alert alert-info">
                    Review the recipient, amount, and description
                    carefully before confirming this payout.
                </div>

                <form method="POST"
                      action="{{ route('payouts.confirm', $payout) }}"
                      onsubmit="this.querySelector('button').disabled = true;">
                    @csrf

                    <button type="submit"
                            class="btn btn-primary w-100">
                        Confirm & Send Payout
                    </button>
                </form>

            @elseif($payout->status === 'AUTHORIZED')
                <div class="alert alert-success">
                    FIB reports that this payout is authorized.
                </div>

            @elseif($payout->status === 'FAILED')
                <div class="alert alert-danger">
                    FIB reports that this payout failed.
                </div>


            @elseif($payout->status === 'CREATE_AUTH_FAILED')
                <div class="alert alert-danger">
                    FIB authentication failed before payout creation.
                </div>

            @elseif($payout->status === 'AUTHORIZE_AUTH_FAILED')
                <div class="alert alert-warning">
                    The payout was created, but authorization
                    could not start because authentication failed.
                    Verify the current transaction status before retrying.
                </div>



            @elseif($payout->status === 'CREATE_REJECTED')
                <div class="alert alert-danger">
                    FIB rejected the payout creation request.
                    No successful payout creation was confirmed.
                </div>


            @elseif($payout->status === 'AUTHORIZATION_REJECTED')
                <div class="alert alert-warning">
                    FIB rejected the authorization request.
                    Check the transaction status before taking
                    any further action.
                </div>

            @elseif(str_contains($payout->status, 'UNKNOWN'))
                <div class="alert alert-warning">
                    The outcome is uncertain.
                    Please verify the transaction before retrying.
                </div>

            @else
                <div class="alert alert-info">
                    The payout is being processed or awaits
                    verification with FIB.
                </div>
            @endif

            @if($payout->fib_payout_id)
                <form method="POST"
                      action="{{ route('payouts.refresh', $payout) }}"
                      class="mt-3">
                    @csrf
                    <button class="btn btn-outline-primary w-100">
                        Check Status with FIB
                    </button>
                </form>
            @endif

        </div>
    </div>
</div>

</body>
</html>
