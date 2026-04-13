<!DOCTYPE html>
<html>
<head>
    <title>Users With Devices</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

    <div class="card shadow-sm">

        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Users With Devices</h5>

            <a href="{{ url('/api/admin/users-devices-csv') }}" class="btn btn-success btn-sm">
                Export CSV
            </a>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-secondary">
                        <tr>
                            <th>#</th>
                            <th>User ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Device ID</th>
                             <th>phone</th>
                             <th>Date</th>
                             <th>Device Name</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($data as $key => $row)

                        <tr>
                            <td>{{ $key + 1 }}</td>
                            <td>{{ $row->user_id }}</td>
                            <td>{{ $row->name }}</td>
                            <td>{{ $row->email }}</td>
                            <td>
                                <span class="badge bg-primary">
                                    {{ $row->device_id }}
                                </span>
                            </td>
                            <td>{{ $row->phone }}</td>
                             <td>{{ $row->created_at}}</td>

                            <td>{{ $row->device_name }}</td>
                        </tr>

                        @empty

                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                No Records Found
                            </td>
                        </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>
    </div>

</div>

</body>
</html>
