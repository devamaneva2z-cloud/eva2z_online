@extends('parking-tag.layout')

@section('title', 'Owner Notified')

@section('header')
    Eva2z SOS
@endsection


@section('content')

    <div style="text-align:center">

        <!-- Success Icon -->

        <div class="icon-circle" style="background:#e6f8ec">

            <div class="icon-box" style="font-size:28px;color:#22c55e">
                &#10004;
            </div>

        </div>


        <!-- Title -->

        <div class="title" style="margin-top:25px">
            Owner Notified Successfully
        </div>

        <div class="subtitle">
            The vehicle owner has been notified via multiple channels.
            They may contact you shortly.
        </div>

    </div>


    <!-- Notification Animation Card -->

    <div
        style="margin-top:30px;height:100px;border-radius:12px;
background:linear-gradient(135deg,#ff6a00,#cbd5f5);
opacity:0.9">
    </div>



    <!-- Notification Method -->

    <div style="margin-top:25px;font-size:12px;color:#6b7280">
        NOTIFICATION METHODS USED
    </div>


    <div
        style="margin-top:10px;background:white;border:1px solid #eee;
border-radius:10px;padding:14px;display:flex;justify-content:space-between;align-items:center">

        <div style="display:flex;gap:10px;align-items:center">

            <div style="font-size:18px">&#128241;</div>

            <div>

                <div style="font-weight:600;font-size:14px">
                    Eva2z App
                </div>

                <div style="font-size:12px;color:#6b7280">
                    Message delivered via in-app notification
                </div>

            </div>

        </div>


        <div style="color:#22c55e;font-size:18px">
             &#10004;
        </div>

    </div>



    <!-- Action Button -->

    <button onclick="window.location='/'" class="btn btn-orange" style="margin-top:30px">
        Notify new vehicle owner nearby
    </button>


    <!-- Report Link -->

    <div style="text-align:center;margin-top:12px">

        <a href="/" style="font-size:13px;color:#ff5a00;text-decoration:none">
            Report Another Issue
        </a>

    </div>



    <!-- Privacy Footer -->

    <div style="margin-top:40px;text-align:center;font-size:12px;color:#9ca3af">

        Your privacy is protected. The person cannot see your details.

    </div>



    <script>
        // automatically redirect to owner reply page after 3 seconds

        setTimeout(function() {

            window.location = "/owner-reply/{{ $notification_id }}";

        }, 3000);
    </script>


@endsection
