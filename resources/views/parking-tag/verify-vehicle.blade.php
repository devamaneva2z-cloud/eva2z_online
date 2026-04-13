<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Eva2z SOS: Verify Vehicle</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f0f4f3;
            min-height: 100vh;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #0a2a1f 0%, #075e54 100%);
            height: 58px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: sticky;
            top: 0;
            z-index: 10;
            box-shadow: 0 2px 12px rgba(0,0,0,0.18);
        }

        .header img {
            height: 30px;
            object-fit: contain;
        }

        /* Page */
        .page {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: calc(100vh - 58px);
            padding: 36px 16px 40px;
        }

        /* Card */
        .card {
            background: white;
            border-radius: 20px;
            padding: 36px 28px 28px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.09);
            text-align: center;
        }

        /* Icon */
        .icon-ring {
            width: 88px;
            height: 88px;
            margin: 0 auto 24px;
            border-radius: 50%;
            background: linear-gradient(135deg, #d0f0dc, #a5d6a7);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .icon-box {
            width: 52px;
            height: 52px;
            background: white;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .title {
            font-size: 22px;
            font-weight: 700;
            color: #1b5e20;
            margin-bottom: 8px;
        }

        .subtitle {
            font-size: 14px;
            color: #6b7280;
            line-height: 1.6;
            margin-bottom: 28px;
        }

        /* Input */
        .input-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #374151;
            text-align: left;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap input {
            width: 100%;
            padding: 15px 16px;
            border-radius: 12px;
            border: 2px solid #e5e7eb;
            font-size: 20px;
            text-align: center;
            outline: none;
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            color: #1b5e20;
            letter-spacing: 3px;
            text-transform: uppercase;
            transition: border-color 0.2s, box-shadow 0.2s;
            background: #fafafa;
        }

        .input-wrap input:focus {
            border-color: #43a047;
            background: white;
            box-shadow: 0 0 0 4px rgba(67, 160, 71, 0.12);
        }

        /* Notice */
        .notice {
            margin-top: 14px;
            background: #f0faf2;
            border: 1px solid #c8e6c9;
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 12.5px;
            color: #2e7d32;
            line-height: 1.5;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            text-align: left;
        }

        .notice-icon {
            font-size: 14px;
            flex-shrink: 0;
            margin-top: 1px;
        }

        /* Error */
        .error {
            color: #e53935;
            font-size: 13px;
            margin-top: 10px;
            font-weight: 500;
            min-height: 18px;
        }

        /* Button */
        .verify-btn {
            margin-top: 22px;
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #43a047, #2e7d32);
            border: none;
            color: white;
            font-size: 15px;
            font-weight: 600;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
            letter-spacing: 0.3px;
            font-family: 'Inter', sans-serif;
        }

        .verify-btn:hover {
            background: linear-gradient(135deg, #388e3c, #1b5e20);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(46, 125, 50, 0.3);
        }

        .verify-btn:active {
            transform: scale(0.98);
        }

        .verify-btn:disabled {
            opacity: 0.65;
            cursor: not-allowed;
            transform: none;
        }

        /* Footer */
        .footer-note {
            margin-top: 20px;
            font-size: 11px;
            color: #b0bec5;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .footer-note::before,
        .footer-note::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e5e7eb;
        }

        @media (max-width: 480px) {
            .card { padding: 28px 20px 24px; border-radius: 16px; }
            .page { padding: 24px 12px; }
        }
    </style>
</head>

<body>

    <div class="header">
        <img src="https://www.eva2z.in/images/LOGO01White.png" alt="Eva2z">
    </div>

    <div class="page">
        <div class="card">

            <div class="icon-ring">
                <div class="icon-box">&#128663;</div>
            </div>

            <div class="title">Verify Vehicle</div>
            <div class="subtitle">Enter the vehicle number from the parking tag to notify the owner.</div>

            <label class="input-label">Vehicle Number</label>
            <div class="input-wrap">
                <input type="text" id="vehicle_number" placeholder="DL01AB8978" maxlength="15"
                    oninput="this.value = this.value.toUpperCase(); clearError()">
            </div>

            <div class="notice">
                <span class="notice-icon">&#128274;</span>
                Notifications are sent only to the registered vehicle owner. Your identity is protected.
            </div>

            <p id="error_msg" class="error"></p>

            <button class="verify-btn" id="verifyBtn" onclick="verifyVehicle()">
                Verify Vehicle &rarr;
            </button>

            <div class="footer-note">Secured by Eva2z</div>

        </div>
    </div>

    <script>
    function clearError() {
        document.getElementById("error_msg").innerText = "";
    }

    function verifyVehicle() {
        const vehicleNumber = document.getElementById("vehicle_number").value.trim();
        const btn = document.getElementById("verifyBtn");
        const errEl = document.getElementById("error_msg");

        if (!vehicleNumber) {
            errEl.innerText = "Please enter the vehicle number.";
            return;
        }

        btn.disabled = true;
        btn.innerText = "Verifying...";

        fetch("/vehicle-search", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ vehicle_number: vehicleNumber })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status) {
                sessionStorage.setItem("vehicle_number", vehicleNumber);
                window.location = "/verify-identity";
            } else {
                errEl.innerText = "Vehicle not found. Please check the number and try again.";
                btn.disabled = false;
                btn.innerText = "Verify Vehicle →";
            }
        })
        .catch(() => {
            errEl.innerText = "Something went wrong. Please try again.";
            btn.disabled = false;
            btn.innerText = "Verify Vehicle →";
        });
    }

    // Allow Enter key
    document.addEventListener("DOMContentLoaded", function () {
        document.getElementById("vehicle_number").addEventListener("keydown", function (e) {
            if (e.key === "Enter") verifyVehicle();
        });
    });
    </script>

</body>
</html>
