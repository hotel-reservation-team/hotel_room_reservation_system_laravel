
<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="card mx-auto shadow p-4" style="max-width: 450px">

        <h3 class="text-center mb-3">Forgot Password</h3>

        <p class="text-muted text-center">
            Enter your Gmail to receive a password reset link.
        </p>

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="form-label">Gmail Address</label>
                <input type="email"
                       name="email"
                       class="form-control"
                       placeholder="example@gmail.com"
                       value="{{ old('email') }}"
                       required>
            </div>

            <button class="btn btn-primary w-100">
                Send Reset Link
            </button>
        </form>

        <a href="/login" class="text-center mt-3">
            Back to Login
        </a>

    </div>
</div>

</body>
</html>
