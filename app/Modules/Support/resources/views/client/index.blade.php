<x-layouts.client title="Pusat Bantuan">
  @include('support::partials.my-tickets', ['tickets' => $tickets, 'action' => route('client.support.store')])
</x-layouts.client>