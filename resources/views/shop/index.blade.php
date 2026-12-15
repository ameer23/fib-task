
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>FIB Demo Shop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background-color: #f5f7fb;
        }

        .product-card {
            border: none;
            border-radius: 16px;
            transition: transform 0.2s;
        }

        .product-card:hover {
            transform: translateY(-4px);
        }

        .product-icon {
            font-size: 64px;
            padding: 35px;
            background: #edf2ff;
            border-radius: 12px;
            text-align: center;
        }
    </style>
</head>

<body>

<nav class="navbar navbar-dark bg-dark py-3">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/">
            FIB Demo Shop
        </a>
        <span class="badge bg-warning text-dark">
            STAGING ENVIRONMENT
        </span>
    </div>
</nav>

<div class="container py-5">

    <div class="text-center mb-5">
        <h1 class="fw-bold">Our Products</h1>
        <p class="text-muted">
            A demo e-commerce store integrated with FIB.
        </p>
    </div>

    <div class="row g-4">

        @foreach($products as $product)
            <div class="col-md-4">
                <div class="card product-card shadow-sm h-100">

                    <div class="card-body p-4">

                        <div class="product-icon mb-4">
                            {{ $product['icon'] }}
                        </div>

                        <h5 class="fw-bold">
                            {{ $product['name'] }}
                        </h5>

                        <p class="text-muted">
                            {{ $product['description'] }}
                        </p>

                        <h4 class="fw-bold">
                            {{ number_format($product['price']) }}
                            IQD
                        </h4>


                        <form action="{{ route('checkout.store') }}"
                              method="POST"
                              class="mt-3">

                            @csrf

                            <input type="hidden"
                                   name="product_id"
                                   value="{{ $product['id'] }}">

                            <input type="hidden"
                                   name="checkout_key"
                                   value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                            <button type="submit" class="btn btn-primary w-100">
                                Checkout
                            </button>
                        </form>

                    </div>

                </div>
            </div>
        @endforeach

    </div>
</div>

</body>
</html>
