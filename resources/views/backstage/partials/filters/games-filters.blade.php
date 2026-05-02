<div class="grid grid-cols-5 gap-1">
    <input wire:loading.attr="disabled" type="text" id="wire-account" wire:model.live="account" placeholder=" Account"
           class="h-10 border border-gray-300 rounded-lg mr-4">
    <input wire:loading.attr="disabled" type="text" id="wire-account" wire:model.live="prizeName" placeholder=" Prize Name"
           class="h-10 border border-gray-300 rounded-lg mr-4">
    <input wire:loading.attr="disabled" type="text" wire:model.live="startDate" id="wire-starts" placeholder=" Start Date"
           class="h-10 border border-gray-300 rounded-lg mr-4">
    <input type="text" wire:model.live="endDate" id="wire-ends" placeholder=" End Date"
           class="h-10 border border-gray-300 rounded-lg mr-4">

    <button wire:click="$dispatch('cleanAll')" class="h-10 bg-white hover:bg-gray-100 text-gray-800
    font-semibold py-2 px-4 border-2 border-gray-400 rounded shadow">
        Clean All
    </button>
</div>

@push('js')
    <script>
        Livewire.on('cleanAll', () => {
        @this.set('account', '');
        @this.set('prizeName', '');
        @this.set('startDate', '');
        @this.set('endDate', '');
        });

        document.addEventListener('livewire:initialized', () => {
            flatpickr("#wire-starts", {
                dateFormat: 'Y-m-d',
                onChange: function(selectedDates, dateStr) {
                    Livewire.find(document.querySelector('[wire\\:id]').getAttribute('wire:id')).set('startDate', dateStr);
                }
            });

            flatpickr("#wire-ends", {
                dateFormat: 'Y-m-d',
                onChange: function(selectedDates, dateStr) {
                    Livewire.find(document.querySelector('[wire\\:id]').getAttribute('wire:id')).set('endDate', dateStr);
                }
            });
        });

    </script>
@endpush
