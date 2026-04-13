@extends('parking-tag.layout')

@section('title', 'Vehicle Owner Response')

@section('header')
    Eva2z SOS: Vehicle Owner Response
@endsection


@section('content')

    <!-- Back Button + Vehicle Info -->

    <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px">

        <a href="#" style="text-decoration:none;font-size:18px;color:#333">?</a>

        <div style="display:flex;align-items:center;gap:10px">

            <div style="font-size:28px">??</div>

            <div>

                <div style="font-weight:600;font-size:14px">
                    Vehicle: ABC-1234
                </div>

                <div style="font-size:12px;color:#6b7280">
                    Vehicle Owner
                </div>

            </div>

        </div>

    </div>



    <!-- Chat Message -->

    <div style="display:flex;gap:10px;margin-top:20px">

        <div style="font-size:18px">??</div>

        <div style="background:white;border-radius:10px;padding:12px;
max-width:80%;border:1px solid #eee">

            <div style="font-size:11px;color:#ff5a00;font-weight:600">
                VEHICLE OWNER
            </div>

            <div style="font-size:14px;margin-top:5px">
                Thanks for informing. I am coming in 2 minutes.
            </div>

            <div style="font-size:10px;color:#9ca3af;margin-top:6px;text-align:right">
                Seen 2:03 PM
            </div>

        </div>

    </div>



    <!-- Spacer -->

    <div style="height:120px"></div>



    <!-- Call Button -->

    <button class="btn btn-orange">
        ?? Call Owner (Masked)
    </button>



    <!-- Reply Button -->

    <button class="btn" style="margin-top:10px;background:#e5e7eb">
        ? Send Reply
    </button>



    <!-- Bottom Navigation -->

    <div
        style="margin-top:30px;border-top:1px solid #eee;padding-top:10px;
display:flex;justify-content:space-around;color:#6b7280;font-size:18px">

        <div>??</div>

        <div style="color:#ff5a00">??</div>

        <div>??</div>

        <div>??</div>

    </div>

@endsection
