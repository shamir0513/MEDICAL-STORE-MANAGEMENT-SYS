@if(session('print_now'))
@push('scripts')
<script>window.addEventListener('load', () => window.print(), {once:true});</script>
@endpush
@endif
