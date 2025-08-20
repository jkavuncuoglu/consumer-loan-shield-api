<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanShield - Page Not Found</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.3.3/dist/tailwind.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #4F46E5, #6366F1); /* LoanShield gradient */
        }
        .logo {
            max-width: 180px;
        }
        .fade-in {
            animation: fadeIn 1.5s ease-in-out forwards;
        }
        @keyframes fadeIn {
            0% {opacity: 0; transform: translateY(20px);}
            100% {opacity: 1; transform: translateY(0);}
        }
    </style>
</head>
<body class="h-screen flex items-center justify-center text-white font-sans">
<div class="text-center fade-in px-6">
    <!-- Optional: Logo -->
    <img src="{{ asset('images/logo.png') }}" alt="LoanShield Logo" class="logo mx-auto mb-6">

    <h1 class="text-6xl md:text-7xl font-bold mb-4">404</h1>
    <h2 class="text-2xl md:text-3xl font-semibold mb-4">Oops! Page Not Found</h2>
    <p class="text-lg md:text-xl mb-6">The page you are looking for doesn’t exist or has been moved.</p>

    <a href="{{ url('/') }}" class="inline-block bg-white text-indigo-600 font-bold px-6 py-3 rounded-lg shadow-lg hover:bg-gray-100 transition">
        Go Back Home
    </a>
</div>
</body>
</html>
