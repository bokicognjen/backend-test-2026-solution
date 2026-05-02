<script>

    @if( Session::has('success') )
        document.addEventListener('DOMContentLoaded', function () {
            swal({
                title: "Great!",
                text: "{{ Session::get('success') }}",
                timer: 1500,
                button: false,
                icon: 'success'
            });
        });
    @endif

</script>
