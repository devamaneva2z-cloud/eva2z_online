@extends('parking-tag.layout')

@section('title', 'Waiting for Owner Reply')

@section('header')
    Eva2z SOS
@endsection


@section('content')

    <div style="text-align:center">

        <div class="icon-circle">

            <div class="icon-box">
                 &#128276;
            </div>

        </div>


        <div class="title" style="margin-top:20px">
            Notifying the Vehicle Owner...
        </div>

        <div class="subtitle">
            Please wait while we contact the owner.
        </div>

    </div>


    <!-- Reply Box -->

    <div id="replyBox" style="margin-top:30px;display:none">

        <div style="background:white;padding:15px;border-radius:10px">

            <div style="font-size:12px;color:#6b7280">
                VEHICLE OWNER
            </div>

            <div id="ownerMessage" style="font-weight:600;margin-top:5px"></div>

        </div>

    </div>


@endsection


<script>
    let notificationId = "{{ $notification_id }}";

    function checkReply() {

        fetch("/check-owner-reply/" + notificationId)

            .then(res => res.json())

            .then(data => {

                if (data.status) {

                    // waiting text hide
                    document.querySelector(".subtitle").innerText = "Owner replied";

                    // reply show
                    document.getElementById("replyBox").style.display = "block";

                    document.getElementById("ownerMessage").innerText = data.message;

                }

            });

    }

    // check every 5 seconds
    setInterval(checkReply, 5000);
</script>
