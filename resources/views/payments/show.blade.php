
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>FIB Payment</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5" style="max-width: 600px;">

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 text-center">

            <h2 class="fw-bold">Pay with FIB</h2>

            <p class="text-muted">
                Order #{{ $order->id }}
            </p>

            <h3 class="my-4">
                {{ number_format($order->amount) }}
                {{ $order->currency }}
            </h3>

            @if(session('error'))
                <div class="alert alert-warning">
                    {{ session('error') }}
                </div>
            @endif

            @if($attempt->status === 'UNPAID')

                <div class="alert alert-info">
                    Awaiting payment approval
                </div>

                @if(
                    $attempt->qr_code &&
                    str_starts_with(
                        $attempt->qr_code,
                        'data:image/png;base64,'
                    )
                )
                    <img
                        src="{{ $attempt->qr_code }}"
                        alt="FIB Payment QR Code"
                        class="img-fluid my-3"
                        style="max-width: 250px;">
                @endif

                <p class="text-muted">
                    Scan the QR code using FIB Personal Staging.
                </p>

                <p class="fw-bold">
                    Readable Code
                </p>

                <div class="bg-light border rounded p-3 fs-4 fw-bold">
                    {{ $attempt->readable_code }}
                </div>

                @if($attempt->personal_app_link)
                    <a href="{{ $attempt->personal_app_link }}"
                       class="btn btn-primary w-100 mt-4">
                        Open FIB Personal App
                    </a>
                @endif

            @elseif($attempt->status === 'CREATING')

                <div class="alert alert-info">
                    Payment creation is processing.
                </div>


            @elseif($attempt->status === 'AUTH_FAILED')

                <div class="alert alert-danger">
                    FIB authentication is currently unavailable.
                    No payment was initiated.
                </div>


            @elseif($attempt->status === 'UNKNOWN')

                <div class="alert alert-warning">
                    We could not verify whether FIB created
                    this payment. Another payment will not
                    be started automatically.
                </div>

            @elseif($attempt->status === 'PAID')

                <div class="alert alert-success">
                    Payment completed successfully.
                </div>

            @else

                <div class="alert alert-secondary">
                    Payment status: {{ $attempt->status }}
                </div>

            @endif

            <a href="{{ route('checkout.show', $order) }}"
               class="btn btn-outline-secondary mt-4">
                Back to Checkout
            </a>

        </div>
    </div>

</div>

@if($attempt->status === 'UNPAID')
    <script>
        const statusUrl = @json(
        route('payments.refresh', $attempt)
    );

        const csrfToken = @json(csrf_token());

        let pollingStopped = false;

        async function checkPaymentStatus() {
            if (pollingStopped) {
                return;
            }

            try {
                const response = await fetch(statusUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                });

                if (response.status === 403 ||
                    response.status === 419) {
                    pollingStopped = true;
                    return;
                }

                const result = await response.json();

                if (!response.ok) {
                    console.warn('Payment verification unavailable');
                    return;
                }

                if (['PAID', 'DECLINED', 'EXPIRED']
                    .includes(result.status)) {
                    pollingStopped = true;
                    window.location.reload();
                    return;
                }

            } catch (error) {
                console.warn('Unable to check payment status');
            } finally {
                if (!pollingStopped) {
                    setTimeout(checkPaymentStatus, 5000);
                }
            }
        }

        setTimeout(checkPaymentStatus, 5000);
    </script>
@endif


</body>
</html>
