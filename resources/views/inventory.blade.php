<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inventory | Stockroom</title>
    <link rel="icon" href="{{ asset('assets/mark.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('assets/inter.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/inventory.css') }}">
    <script src="{{ asset('assets/inventory.js') }}" defer></script>
</head>
<body>
    @include('icons')
    <header class="site-header">
        <div class="container d-flex align-items-center justify-content-between">
            <div class="brand d-flex align-items-center">
                <img src="{{ asset('assets/mark.svg') }}" width="36" height="38" alt="">
                Stockroom
            </div>
            <div class="today d-flex align-items-center gap-2">
                <svg class="icon" aria-hidden="true"><use href="#calendar"/></svg>
                <time id="today"></time>
            </div>
        </div>
    </header>
    <main class="container">
        <h1 class="visually-hidden">Stockroom inventory</h1>
        <section class="overview" aria-label="Inventory summary">
            <dl class="metrics mb-0">
                <div class="value">
                    <dt><svg class="icon" aria-hidden="true"><use href="#coins"/></svg>Total inventory value</dt>
                    <dd id="total-value"></dd>
                </div>
                <div>
                    <dt><svg class="icon" aria-hidden="true"><use href="#box"/></svg>Products</dt>
                    <dd id="product-count"></dd>
                </div>
                <div>
                    <dt><svg class="icon" aria-hidden="true"><use href="#layers"/></svg>Units in stock</dt>
                    <dd id="unit-count"></dd>
                </div>
            </dl>
        </section>

        <section class="card entry" aria-labelledby="form-title">
            <div class="d-flex align-items-center justify-content-between">
                <h2><svg class="icon" aria-hidden="true"><use href="#box"/></svg><span id="form-title">Product details</span></h2>
                <button type="button" class="btn cancel" id="cancel" hidden>Cancel edit</button>
            </div>
            <form id="product-form" action="{{ route('products.store') }}" method="post" novalidate>
                @csrf
                <div class="row g-3">
                    <div class="col-12 col-lg">
                        <label class="form-label" for="product_name">Product name</label>
                        <input type="text" class="form-control" id="product_name" name="product_name"
                            placeholder="Enter product name" maxlength="120" required aria-describedby="name-error">
                        <div class="invalid-feedback" id="name-error"></div>
                    </div>
                    <div class="col-6 col-lg-3 quantity-field">
                        <label class="form-label" for="quantity_in_stock">Quantity in stock</label>
                        <input type="text" inputmode="numeric" class="form-control" id="quantity_in_stock"
                            name="quantity_in_stock" placeholder="0" required aria-describedby="quantity-error">
                        <div class="invalid-feedback" id="quantity-error"></div>
                    </div>
                    <div class="col-6 col-lg-3 price-field">
                        <label class="form-label" for="price_per_item">Price per item<span class="visually-hidden"> in USD</span></label>
                        <div class="position-relative">
                            <span class="currency" aria-hidden="true">$</span>
                            <input type="text" inputmode="decimal" class="form-control" id="price_per_item"
                                name="price_per_item" placeholder="0.00" required aria-describedby="price-error">
                            <div class="invalid-feedback" id="price-error"></div>
                        </div>
                    </div>
                    <div class="col-12 col-lg-auto submit-wrap">
                        <button class="btn btn-primary w-100" id="submit" type="submit">
                            <svg class="icon" aria-hidden="true"><use href="#plus"/></svg>
                            <span>Add product</span>
                        </button>
                    </div>
                </div>
                <div id="form-error" class="alert alert-danger mb-0 mt-3" role="alert" hidden></div>
            </form>
        </section>

        <section class="card inventory" aria-labelledby="list-title">
            <div class="table-heading d-flex align-items-center justify-content-between">
                <h2 id="list-title"><svg class="icon" aria-hidden="true"><use href="#list"/></svg>Inventory</h2>
                <label class="sort-control">
                    <svg class="icon" aria-hidden="true"><use href="#sort"/></svg>
                    <select id="sort-order" class="form-select" aria-label="Order by datetime submitted">
                        <option value="desc">Newest first</option>
                        <option value="asc">Oldest first</option>
                    </select>
                    <svg class="icon" aria-hidden="true"><use href="#chevron"/></svg>
                </label>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0" aria-labelledby="list-title">
                    <thead>
                        <tr>
                            <th scope="col">Product name</th>
                            <th scope="col" class="numeric">Quantity in stock</th>
                            <th scope="col" class="numeric">Price per item</th>
                            <th scope="col" id="date-heading" aria-sort="descending">Datetime submitted</th>
                            <th scope="col" class="numeric">Total value number</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody id="rows"></tbody>
                    <tbody id="empty" hidden>
                        <tr>
                            <td colspan="6" class="text-center">
                                <div class="empty-icon"><svg class="icon" aria-hidden="true"><use href="#open-box"/></svg></div>
                                <strong>No products yet</strong>
                                <p class="mb-0">Add a product above to see it here.</p>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row" colspan="4">Grand total</th>
                            <td class="numeric" id="grand-total"></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
        <noscript>Please enable JavaScript to add, view and edit products.</noscript>
        <div class="notice" id="notice" role="status" aria-live="polite"></div>
    </main>

    <template id="row-template">
        <tr>
            <th scope="row" class="name"></th>
            <td class="numeric quantity" data-label="Quantity in stock"></td>
            <td class="numeric price" data-label="Price per item"></td>
            <td data-label="Datetime submitted"><time></time></td>
            <td class="numeric total" data-label="Total value number"></td>
            <td class="action">
                <button class="btn edit" type="button">
                    <svg class="icon" aria-hidden="true"><use href="#edit"/></svg>Edit
                </button>
            </td>
        </tr>
    </template>
    <script>const initialInventory = {{ Js::from($inventory) }};</script>
</body>
</html>
