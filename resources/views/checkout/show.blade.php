
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Checkout - FIB Demo Shop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-dark py-3">
    <div class="container">
        <a href="{{ route('shop.index') }}"
           class="navbar-brand fw-bold">
            FIB Demo Shop
        </a>

        <span class="badge bg-warning text-dark">
            STAGING
        </span>
    </div>
</nav>

<div class="container py-5" style="max-width: 650px;">

    <a href="{{ route('shop.index') }}"
       class="text-decoration-none">
        ← Back to Shop
    </a>

    <div class="card shadow-sm border-0 mt-4">
        <div class="card-body p-4">

            <h2 class="fw-bold mb-4">Checkout</h2>

            <p class="text-muted">
                Order #{{ $order->id }}
            </p>

            <div class="d-flex justify-content-between">
                <span>Product</span>
                <strong>{{ $order->product_name }}</strong>
            </div>

            <hr>

            <div class="d-flex justify-content-between">
                <span>Total</span>
                <strong>
                    {{ number_format($order->amount) }}
                    {{ $order->currency }}
                </strong>
            </div>

            <hr>

            <div class="d-flex justify-content-between">
                <span>Status</span>
                <span class="badge bg-warning text-dark">
                    {{ $order->status }}
                </span>
            </div>


            @if($order->status !== 'PAID')
                <form action="{{ route('payments.store', $order) }}"
                      method="POST"
                      class="mt-4"
                      onsubmit="this.querySelector('button').disabled = true;">

                    @csrf

                    <button type="submit"
                            class="btn btn-primary w-100">
                        Pay with FIB
                    </button>
                </form>
            @else
                <div class="alert alert-success mt-4">
                    This order has already been paid.
                </div>
            @endif


            <p class="text-muted small text-center mt-3 mb-0">
                Test environment only. No real money.
            </p>
        </div>
    </div>
</div>

</body>
</html>
