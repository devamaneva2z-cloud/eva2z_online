@extends('parking-tag.layout')

@section('title', 'Verify Identity')

@section('content')

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
    body { font-family: 'Inter', -apple-system, sans-serif !important; background: #f0f4f3 !important; }

    .identity-card {
        background: white;
        border-radius: 20px;
        padding: 32px 26px 28px;
        width: 100%;
        max-width: 400px;
        margin: 0 auto;
        box-shadow: 0 8px 32px rgba(0,0,0,0.09);
        text-align: center;
    }

    .vehicle-badge {
        background: linear-gradient(135deg, #f0faf2, #e8f5e9);
        border: 1px solid #c8e6c9;
        border-radius: 12px;
        padding: 13px 16px;
        margin-bottom: 24px;
        text-align: left;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .vehicle-badge .badge-row {
        font-size: 13.5px;
        color: #333;
    }

    .vehicle-badge .badge-row b {
        color: #1b5e20;
    }

    .icon-ring {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: linear-gradient(135deg, #d0f0dc, #a5d6a7);
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
    }

    .icon-box {
        width: 48px;
        height: 48px;
        background: white;
        border-radius: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    }

    .id-title {
        font-size: 21px;
        font-weight: 700;
        color: #1b5e20;
        margin-bottom: 6px;
    }

    .id-subtitle {
        font-size: 13.5px;
        color: #6b7280;
        line-height: 1.6;
        margin-bottom: 26px;
    }

    .field-group {
        text-align: left;
        margin-bottom: 16px;
    }

    .field-label {
        display: block;
        font-size: 11.5px;
        font-weight: 600;
        color: #374151;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        margin-bottom: 7px;
    }

    .field-input {
        width: 100%;
        padding: 13px 15px;
        border-radius: 11px;
        border: 2px solid #e5e7eb;
        font-size: 15px;
        font-family: 'Inter', sans-serif;
        color: #111;
        outline: none;
        background: #fafafa;
        transition: border-color 0.2s, box-shadow 0.2s;
        box-sizing: border-box;
    }

    .field-input:focus {
        border-color: #43a047;
        background: white;
        box-shadow: 0 0 0 4px rgba(67,160,71,0.12);
    }

    .phone-row {
        display: flex;
        gap: 0;
    }

    .phone-prefix {
        background: #f0faf2;
        border: 2px solid #e5e7eb;
        border-right: none;
        border-radius: 11px 0 0 11px;
        padding: 13px 12px;
        font-size: 14px;
        font-weight: 600;
        color: #2e7d32;
        white-space: nowrap;
        display: flex;
        align-items: center;
    }

    .phone-row .field-input {
        border-radius: 0 11px 11px 0;
        border-left: 1px solid #e5e7eb;
    }

    .submit-btn {
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, #43a047, #2e7d32);
        border: none;
        color: white;
        font-size: 15px;
        font-weight: 600;
        border-radius: 12px;
        cursor: pointer;
        font-family: 'Inter', sans-serif;
        transition: all 0.2s;
        margin-top: 20px;
        letter-spacing: 0.2px;
    }

    .submit-btn:hover {
        background: linear-gradient(135deg, #388e3c, #1b5e20);
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(46,125,50,0.28);
    }

    .submit-btn:active { transform: scale(0.98); }

    .submit-btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none;
    }

    .status-msg {
        margin-top: 12px;
        font-size: 13.5px;
        font-weight: 500;
        min-height: 20px;
        text-align: center;
    }

    /* OTP section */
    .otp-section {
        margin-top: 22px;
        padding-top: 20px;
        border-top: 1px solid #f0f0f0;
        text-align: left;
    }

    .otp-hint {
        font-size: 13px;
        color: #6b7280;
        margin-bottom: 12px;
        text-align: center;
    }

    .otp-input {
        width: 100%;
        padding: 15px;
        border-radius: 11px;
        border: 2px solid #e5e7eb;
        font-size: 22px;
        text-align: center;
        letter-spacing: 6px;
        font-weight: 700;
        font-family: 'Inter', sans-serif;
        color: #1b5e20;
        outline: none;
        background: #fafafa;
        transition: border-color 0.2s, box-shadow 0.2s;
        box-sizing: border-box;
    }

    .otp-input:focus {
        border-color: #43a047;
        background: white;
        box-shadow: 0 0 0 4px rgba(67,160,71,0.12);
    }

    .footer-note {
        margin-top: 22px;
        font-size: 11px;
        color: #b0bec5;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .footer-note::before, .footer-note::after {
        content: '';
        flex: 1;
        height: 1px;
        background: #e5e7eb;
    }
</style>

<div class="identity-card">

    {{-- Vehicle badge --}}
    @if (isset($vehicle))
        <div class="vehicle-badge">
            <div class="badge-row"><b>&#128663; Vehicle:</b> {{ $vehicle->vehicle_number }}</div>
            <div class="badge-row"><b>&#128100; Owner:</b> {{ $vehicle->user->name ?? 'Owner' }}</div>
        </div>
        <script>sessionStorage.setItem("vehicle_number", "{{ $vehicle->vehicle_number }}");</script>
    @endif

    <div class="icon-ring">
        <div class="icon-box">&#9888;</div>
    </div>

    <div class="id-title">Verify Your Identity</div>
    <div class="id-subtitle">To prevent fake alerts, please verify your details before sending a notification.</div>

    <form id="otpForm">
        @csrf

        <div class="field-group">
            <label class="field-label">Your Name</label>
            <input type="text" id="name" class="field-input" placeholder="Enter your full name" required autocomplete="name">
        </div>

        <div class="field-group">
            <label class="field-label">Mobile Number</label>
            <div class="phone-row">
                <span class="phone-prefix">+91</span>
                <input type="tel" id="phone" class="field-input" placeholder="10-digit number" maxlength="10" required autocomplete="tel">
            </div>
        </div>

        <button type="submit" id="otpBtn" class="submit-btn">Send OTP</button>

        <p id="otp_message" class="status-msg"></p>
    </form>

    {{-- OTP input --}}
    <div id="otp_section" class="otp-section" style="display:none">
        <p class="otp-hint">Enter the 6-digit OTP sent to your mobile.</p>
        <input type="tel" id="otp" class="otp-input" placeholder="&#xB7;&#xB7;&#xB7;&#xB7;&#xB7;&#xB7;" maxlength="6">
        <button onclick="verifyOtp()" class="submit-btn" style="margin-top:14px">Verify OTP &rarr;</button>
    </div>

    <div class="footer-note">Secured by Eva2z</div>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("otpForm");
    if (form) form.addEventListener("submit", function (e) { e.preventDefault(); sendOtp(); });
});

function sendOtp() {
    let name  = document.getElementById("name").value.trim();
    let phone = document.getElementById("phone").value.trim().replace(/\D/g, "");
    let btn   = document.getElementById("otpBtn");

    if (!name)              { showMsg("Please enter your name.", "red"); return; }
    if (phone.length !== 10){ showMsg("Enter a valid 10-digit mobile number.", "red"); return; }
    if (btn.disabled)       return;

    btn.disabled  = true;
    btn.innerText = "Sending OTP...";

    fetch("{{ route('send.otp') }}", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ name, phone })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status) {
            sessionStorage.setItem("visitor_name",  name);
            sessionStorage.setItem("visitor_phone", phone);
            showMsg(data.message || "OTP sent successfully.", "#2e7d32");
            document.getElementById("otp_section").style.display = "block";
            btn.innerText = "OTP Sent &#10003;";
        } else {
            showMsg(data.message || "Failed to send OTP.", "red");
            resetBtn();
        }
    })
    .catch(() => { showMsg("Something went wrong. Try again.", "red"); resetBtn(); });

    function resetBtn() {
        btn.disabled  = false;
        btn.innerText = "Send OTP";
    }
}

function verifyOtp() {
    let otp = document.getElementById("otp").value.trim();
    if (otp.length !== 6) { alert("Enter a valid 6-digit OTP."); return; }

    fetch("/verify-otp", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ otp })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status) {
            if (!sessionStorage.getItem("visitor_phone")) {
                alert("Session expired. Please verify again.");
                window.location.reload();
                return;
            }
            window.location.href = "/contact-owner";
        } else {
            alert(data.message || "Invalid OTP. Please try again.");
        }
    })
    .catch(() => { alert("Verification failed. Please try again."); });
}

function showMsg(msg, color) {
    const el = document.getElementById("otp_message");
    el.innerText = msg;
    el.style.color = color;
}
</script>

@endsection
