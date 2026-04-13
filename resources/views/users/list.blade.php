<!DOCTYPE html>
<html>
<head>
    <title>User Purchase Table</title>

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 20px;
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
            color: #333;
        }

        .table-container {
            max-width: 1200px;
            margin: auto;
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #4f46e5;
            color: #fff;
        }

        th, td {
            padding: 12px 10px;
            text-align: left;
        }

        th {
            font-weight: 500;
        }

        tbody tr {
            border-bottom: 1px solid #eee;
            transition: 0.2s;
        }

        tbody tr:hover {
            background: #f9fafb;
        }

        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            color: white;
        }

        .success {
            background: #22c55e;
        }

        .danger {
            background: #ef4444;
        }

        .product-tag {
            background: #eef2ff;
            padding: 5px 8px;
            border-radius: 5px;
            margin-right: 5px;
            display: inline-block;
            margin-bottom: 3px;
        }

        .no-product {
            color: #ef4444;
        }
    </style>
</head>
<body>

<h2>?? User Purchase Report</h2>

<div class="table-container">

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Products</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>

        @foreach($groupedUsers as $userId => $userGroup)

            @php
                $user = $userGroup->first();
                $products = $userGroup->pluck('product_name')->filter()->unique();
            @endphp

            <tr>
                <td>{{ $loop->iteration }}</td>

                <td>{{ $user->name }}</td>

                <td>{{ $user->email }}</td>

                <td>{{ $user->phone ?? 'N/A' }}</td>

                <td>
                    @if($products->count() > 0)

                        @foreach($products as $product)
                            <span class="product-tag">{{ $product }}</span>
                        @endforeach

                    @else
                        <span class="no-product">No product</span>
                    @endif
                </td>

                <td>
                    @if($products->count() > 0)
                        <span class="badge success">Purchased</span>
                    @else
                        <span class="badge danger">No Purchase</span>
                    @endif
                </td>

            </tr>

        @endforeach

        </tbody>
    </table>

</div>

</body>
</html>