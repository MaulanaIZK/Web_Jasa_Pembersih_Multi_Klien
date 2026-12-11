<x-layouts.customer title="Pusat Bantuan">
  @include('support::partials.my-tickets', ['tickets' => $tickets, 'action' => route('customer.support.store')])
</x-layouts.customer>