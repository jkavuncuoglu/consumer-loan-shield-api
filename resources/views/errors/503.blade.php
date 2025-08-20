<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoanShield - Coming Soon</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.3.3/dist/tailwind.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #4F46E5, #6366F1); /* LoanShield-like gradient */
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
    <!-- Optional: Add LoanShield logo here -->
    <img src="{{ asset('images/logo.png') }}" alt="LoanShield Logo" class="logo mx-auto mb-6">

    <h1 class="text-4xl md:text-5xl font-bold mb-4">We're Updating Our Site</h1>
    <p class="text-lg md:text-xl mb-6">LoanShield is currently undergoing maintenance. We'll be back shortly to help you make smarter loan decisions!</p>

    <!-- Optional Countdown -->
    <div id="countdown" class="text-2xl font-semibold"></div>

    <p class="mt-6 text-sm opacity-80">Thank you for your patience.</p>
</div>

<script>
    // Optional Countdown Example (until a fixed date)
    const countdown = document.getElementById('countdown');
    const targetDate = new Date(new Date().getTime() + 24*60*60*1000); // 24h from now

    const updateCountdown = () => {
        const now = new Date();
        const diff = targetDate - now;

        if(diff <= 0){
            countdown.textContent = "We're back online!";
            return;
        }

        const hours = Math.floor(diff / (1000 * 60 * 60));
        const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((diff % (1000 * 60)) / 1000);

        countdown.textContent = `${hours}h ${minutes}m ${seconds}s`;
    };

    setInterval(updateCountdown, 1000);
    updateCountdown();
</script>
</body>
</html>
