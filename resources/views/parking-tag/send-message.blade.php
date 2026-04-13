@extends('parking-tag.layout')

@section('title', 'Send Message')

@section('header')
    Eva2z SOS: Send Message to Vehicle's Owner
@endsection


@section('content')

    <div style="text-align:center">

        <div class="title">
            Add a Message (Required)
        </div>

        <div class="subtitle">
            Type a short message to let the owner know the specifics.
        </div>

    </div>


    <div style="margin-top:25px">

        <label style="font-size:13px;color:#555">
            Message
        </label>

        <textarea class="input" rows="5" placeholder="Example: Your car is blocking the gate." style="resize:none"></textarea>

    </div>


    <div
        style="margin-top:18px;background:#f1f5f9;padding:14px;border-radius:10px;display:flex;gap:10px;align-items:flex-start">

        <div style="font-size:18px">??</div>

        <div>

            <div style="font-weight:600;font-size:14px">
                Privacy Protection
            </div>

            <div style="font-size:12px;color:#6b7280">
                Your phone number will NOT be shared with the vehicle owner.
            </div>

        </div>

    </div>


    <button class="btn btn-orange" style="margin-top:35px">
        Send Notification
    </button>


@endsection
