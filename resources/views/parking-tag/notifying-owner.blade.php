@extends('parking-tag.layout')

@section('title', 'Notifying Owner')

@section('header')
    Eva2z SOS
@endsection


@section('content')

    <div style="text-align:center">

        <!-- Icon -->

        <div class="icon-circle" style="background:#e8f0ff">

            <div class="icon-box" style="font-size:28px">??</div>

        </div>


        <!-- Title -->

        <div class="title" style="margin-top:25px">
            Notifying the Vehicle Owner...
        </div>

        <div class="subtitle">
            Please wait while we contact the owner.
        </div>

    </div>


    <!-- Progress -->

    <div style="margin-top:35px">

        <div style="display:flex;justify-content:space-between;font-size:13px;color:#6b7280;margin-bottom:6px">

            <span>Sending secure notification...</span>

            <span id="progressPercent">65%</span>

        </div>


        <div style="width:100%;background:#e5e7eb;height:6px;border-radius:6px">

            <div id="progressBar" style="width:65%;height:6px;background:#3b82f6;border-radius:6px"></div>

        </div>

    </div>


    <!-- Privacy Note -->

    <div style="margin-top:15px;text-align:center;font-size:12px;color:#6b7280">

        ?? Your information is kept private

    </div>


    <!-- Vehicle Info Card -->

    <div
        style="margin-top:30px;background:white;border-radius:12px;padding:14px;display:flex;align-items:center;gap:12px;border:1px solid #eee">

        <div style="font-size:26px">??</div>

        <div style="text-align:left">

            <div style="font-size:11px;color:#6b7280">
                VEHICLE IDENTIFIED
            </div>

            <div style="font-weight:600;font-size:14px">
                ABC-1234 · Blue Sedan
            </div>

        </div>

    </div>


    <!-- Footer -->

    <div style="margin-top:60px;text-align:center;font-size:12px;color:#9ca3af">

        This process usually takes less than 30 seconds

    </div>

@endsection
