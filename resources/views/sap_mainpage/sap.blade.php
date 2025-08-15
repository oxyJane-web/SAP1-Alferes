@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    {{-- SUCCESS ALERT --}}
    @if(session('success'))
        <div class="alert alert-success shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    {{-- MAIN ROW --}}
    <div class="row g-4">
        
        {{-- RIGHT COLUMN: Architecture (placed first visually) --}}
        <div class="col-lg-4 order-lg-2">
            @php
                $step = session('display_step', session('micro_step', -1));
                $microLabel = ($step < 0) ? 'START' : 'T' . $step;
                $flow = session('execution_flow', []);
                $active = session('active_boxes', []);
                $binAX = isset($flow['AX']) ? str_pad(decbin(intval($flow['AX'])), 8, '0', STR_PAD_LEFT) : 'XXXXXXXX';
                $binBX = isset($flow['BX']) ? str_pad(decbin(intval($flow['BX'])), 8, '0', STR_PAD_LEFT) : 'XXXXXXXX';
                $signals = ['Cp','Ep','Lm','Er','Li','Ei','La','Ea','Su','Eu','Lb','Lo','Hlt'];
                $labels  = ['Cp','Ep','Lm̅','Er̅','Li̅','Ei̅','La̅','Ea','Su','Eu','Lb̅','Lo̅','Hlt'];
                $states  = session('control_signals', []);
            @endphp

            {{-- MICRO STEP --}}
            <div class="card shadow-sm mb-3">
                <div class="card-body text-center">
                    <h5 class="fw-bold mb-0">Instruction Flow</h5>
                    <small class="text-muted">Micro-step: {{ $microLabel }}</small>
                </div>
            </div>

            {{-- ARCHITECTURE GRID --}}
            <div class="card shadow-sm">
                <div class="card-body p-2">
                    <div class="row g-2">
                        @foreach([
                            ['box-pc','Program Counter',$flow['PC'] ?? '----'],
                            ['box-mar','MAR',$flow['MAR2'] ?? ($flow['MAR1'] ?? '----')],
                            ['box-ram','RAM',$flow['ROM2'] ?? ($flow['ROM1'] ?? '--------')],
                            ['box-inputreg','Instruction Register',$flow['INREG'] ?? ($flow['IR'] ?? '--------')],
                            ['box-control','Control Unit',$flow['CU'] ?? '----'],
                            ['box-bus','Bus',$flow['BUS'] ?? '--------'],
                            ['box-areg','A Register',$binAX],
                            ['box-alureg','ALU',$flow['ALU'] ?? '--------'],
                            ['box-breg','B Register',$binBX],
                            ['box-outputreg','Output Register',$flow['OUTREG'] ?? '--------'],
                            ['box-binary','Binary Display',$flow['BINARY'] ?? '--------'],
                        ] as [$id,$label,$value])
                            <div class="col-6">
                                <div class="border rounded p-2 text-center {{ in_array($id,$active) ? 'bg-light border-danger shadow' : 'bg-white' }}">
                                    <div class="fw-bold small">{{ $label }}</div>
                                    <div class="text-monospace">{{ $value }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- CONTROL SIGNALS --}}
            <div class="card shadow-sm mt-3">
                <div class="card-body text-center">
                    <h6 class="fw-bold">Control Signals</h6>
                    @foreach($signals as $i => $sig)
                        @php $on = $states[$sig] ?? false; @endphp
                        <span class="badge {{ $on ? 'bg-success' : 'bg-secondary' }} m-1">
                            {{ $labels[$i] }}
                        </span>
                    @endforeach
                    <div class="mt-2 small text-muted">
                        Control Vector: {{ implode('', array_map(fn($s) => (int)($states[$s] ?? 0), $signals)) }}
                    </div>
                </div>
            </div>
        </div>

        {{-- LEFT COLUMN: Controls + Tables --}}
        <div class="col-lg-8 order-lg-1">

            {{-- REGISTERS --}}
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <strong>AX:</strong> {{ session('AX', 0) }} &nbsp;
                    <strong>BX:</strong> {{ session('BX', 0) }}
                </div>
            </div>

            {{-- BUTTONS --}}
            <div class="card shadow-sm mb-4">
                <div class="card-body d-flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('sap.step') }}">
                        @csrf
                        <button class="btn btn-primary" {{ session('done') ? 'disabled' : '' }}>Next Step</button>
                    </form>
                    <form method="POST" action="{{ route('sap.last.step') }}">
                        @csrf
                        <button class="btn btn-secondary" {{ empty(session('history', [])) ? 'disabled' : '' }}>Previous Step</button>
                    </form>
                    <form method="POST" action="{{ route('sap.reset') }}">
                        @csrf
                        <button class="btn btn-warning">Reset Session</button>
                    </form>
                    <form method="POST" action="{{ route('sap.runAll') }}">
                        @csrf
                        <button class="btn btn-success" {{ session('done') ? 'disabled' : '' }}>Run All</button>
                    </form>
                    <button type="button" id="stopRunAllBtn" class="btn btn-danger" disabled>Stop</button>
                    <form method="POST" action="{{ route('sap.flow.clear') }}">
                        @csrf
                        <button class="btn btn-outline-dark">Clear Flow</button>
                    </form>
                    <form method="GET" action="{{ route('sap.upload.form') }}">
                        <button class="btn btn-info">Upload Excel</button>
                    </form>
                </div>
            </div>

            {{-- MEMORY --}}
            <div class="card shadow-sm mb-4">
                <div class="card-header fw-bold">Memory Contents</div>
                <div class="table-responsive" style="max-height: 200px;">
                    <table class="table table-sm table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Address</th>
                                <th>Instruction</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(App\Models\Memory::orderBy('address')->get() as $mem)
                                <tr>
                                    <td class="text-center">{{ $mem->address }}</td>
                                    <td class="text-center">{{ $mem->instruction }}</td>
                                    <td class="text-center">
                                        <button class="btn btn-outline-primary btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editMemoryModal"
                                                data-id="{{ $mem->id }}"
                                                data-address="{{ $mem->address }}"
                                                data-instruction="{{ $mem->instruction }}">
                                            Edit
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- EXECUTION TRACE --}}
            <div class="card shadow-sm">
                <div class="card-header fw-bold">Execution Trace</div>
                <div class="table-responsive" style="max-height: 250px;">
                    <table class="table table-sm table-striped table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th>PC</th>
                                <th>Controller</th>
                                <th>AX</th>
                                <th>BX</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(App\Models\ExecutionLog::orderBy('pc_address')->get() as $log)
                                <tr>
                                    <td class="text-center">{{ $log->pc_address }}</td>
                                    <td>{{ $log->active_controller }}</td>
                                    <td class="text-center">{{ session("AX_{$log->pc_address}", 0) }}</td>
                                    <td class="text-center">{{ session("BX_{$log->pc_address}", 0) }}</td>
                                    <td>
                                        @foreach(['LDA','ADD','SUB','OUT','HLT'] as $ctrl)
                                            @php
                                                $isActive = ($log->active_controller === $ctrl);
                                            @endphp
                                            <span class="badge {{ $isActive ? 'bg-success' : 'bg-warning text-dark' }}">
                                                {{ $ctrl }}: {{ $isActive ? 'active' : 'inactive' }}
                                            </span>
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

{{-- EDIT MEMORY MODAL --}}
<div class="modal fade" id="editMemoryModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="editMemoryForm">
            @csrf @method('PUT')
            <div class="modal-content">
                <div class="modal-header">
                    <h5>Edit Memory</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="memoryId">
                    <div class="mb-3">
                        <label>Address</label>
                        <input type="text" name="address" id="memoryAddress" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Instruction</label>
                        <input type="text" name="instruction" id="memoryInstruction" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-primary">Save</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- JS --}}
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('editMemoryModal');
    modal.addEventListener('show.bs.modal', e => {
        const btn = e.relatedTarget;
        const id = btn.dataset.id;
        document.getElementById('memoryId').value = id;
        document.getElementById('memoryAddress').value = btn.dataset.address;
        document.getElementById('memoryInstruction').value = btn.dataset.instruction;
        document.getElementById('editMemoryForm').action = `/memory/${id}`;
    });

    const STEP_URL = "{{ route('sap.step') }}";
    const autoRun = localStorage.getItem('sap_autoRun') === '1';
    const stopBtn = document.getElementById('stopRunAllBtn');

    async function postStep() {
        await fetch(STEP_URL, {
            method: 'POST',
            headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'}
        });
        location.reload();
    }

    stopBtn.addEventListener('click', () => {
        localStorage.removeItem('sap_autoRun');
        stopBtn.disabled = true;
    });

    document.querySelector(`form[action="{{ route('sap.runAll') }}"]`).addEventListener('submit', e => {
        e.preventDefault();
        localStorage.setItem('sap_autoRun', '1');
        stopBtn.disabled = false;
        postStep();
    });

    if (autoRun) {
        stopBtn.disabled = false;
        setTimeout(postStep, 500);
    }
});
</script>
@endsection
