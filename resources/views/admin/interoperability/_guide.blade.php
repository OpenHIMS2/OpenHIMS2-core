{{-- Integration documentation shown on the Interoperability page. --}}

{{-- ── Quick start ───────────────────────────────────────────────────────── --}}
<div class="card border shadow-sm mb-3">
    <div class="card-header bg-f8 py-2 d-flex justify-content-between align-items-center">
        <span class="fw-semibold small"><i class="bi bi-1-circle-fill me-1 text-primary"></i>Quick start</span>
        <button class="btn btn-sm btn-outline-secondary py-0 px-1" onclick="copyBlock(this)"><i class="bi bi-clipboard"></i></button>
    </div>
    <div class="card-body">
        <p class="small text-muted mb-2">
            Every request carries the key in an <span class="mono-sm">Authorization: Bearer</span> header.
            <span class="mono-sm">X-API-Key</span> is accepted too, for clients that cannot set an
            Authorization header.
        </p>
<div class="iop-code"><span class="c"># 1. Discover what this server supports (no key needed)</span>
curl {{ $baseUrl }}/metadata

<span class="c"># 2. Find a patient by NIC</span>
curl -H <span class="s">"Authorization: Bearer ohims_xxxx_yyyy"</span> \
     <span class="s">"{{ $baseUrl }}/Patient?identifier=199012345678"</span>

<span class="c"># 3. Pull that patient's entire record in one call</span>
curl -H <span class="s">"Authorization: Bearer ohims_xxxx_yyyy"</span> \
     <span class="s">"{{ $baseUrl }}/Patient/42/\$everything"</span></div>

        <div class="alert border-0 py-2 small mt-3 mb-0" style="background:#f0fdf4;border:1px solid #bbf7d0!important">
            <i class="bi bi-lightbulb-fill me-2 text-success"></i>
            <strong>Use <span class="mono-sm">$everything</span>.</strong> It returns the patient plus every
            encounter, condition, observation, prescription, allergy and procedure in a single Bundle.
            Without it, syncing one patient means six separate searches.
        </div>
    </div>
</div>

{{-- ── How coding works ──────────────────────────────────────────────────── --}}
<div class="card border shadow-sm mb-3">
    <div class="card-header bg-f8 py-2">
        <span class="fw-semibold small"><i class="bi bi-2-circle-fill me-1 text-primary"></i>What the codes mean</span>
    </div>
    <div class="card-body">
        <p class="small text-muted">
            Resources carry standard codes wherever an admin has mapped the underlying concept.
            The local wording is always present in <span class="mono-sm">text</span>; the code, when it
            exists, is in <span class="mono-sm">coding</span>.
        </p>

        <table class="table table-sm res-table mb-3">
            <thead class="table-light">
                <tr><th>Resource</th><th>Coded to</th><th>Comes from</th></tr>
            </thead>
            <tbody>
                <tr><td class="mono-sm">MedicationRequest</td><td><span class="scope-pill">RxNorm</span></td><td class="small text-muted">Drug mapped in Drugs Management</td></tr>
                <tr><td class="mono-sm">Condition</td><td><span class="scope-pill">ICD-10-CM</span></td><td class="small text-muted">Term mapped in Terminology Management</td></tr>
                <tr><td class="mono-sm">Observation</td><td><span class="scope-pill">LOINC</span></td><td class="small text-muted">Vitals use fixed LOINC codes; investigations use the mapped term</td></tr>
                <tr><td class="mono-sm">AllergyIntolerance</td><td><span class="text-muted small">not coded</span></td><td class="small text-muted">Allergen is free text — we do not claim otherwise</td></tr>
            </tbody>
        </table>

        <p class="small fw-semibold mb-1">A coded prescription looks like this:</p>
<div class="iop-code">{
  <span class="k">"resourceType"</span>: <span class="s">"MedicationRequest"</span>,
  <span class="k">"medicationCodeableConcept"</span>: {
    <span class="k">"coding"</span>: [{
      <span class="k">"system"</span>:  <span class="s">"http://www.nlm.nih.gov/research/umls/rxnorm"</span>,
      <span class="k">"code"</span>:    <span class="s">"6809"</span>,
      <span class="k">"display"</span>: <span class="s">"metformin"</span>
    }],
    <span class="k">"text"</span>: <span class="s">"Metformin"</span>          <span class="c">// what the ward actually calls it</span>
  },
  <span class="k">"dosageInstruction"</span>: [{ <span class="k">"text"</span>: <span class="s">"500 mg bd 30 days"</span>, <span class="k">"route"</span>: { <span class="k">"text"</span>: <span class="s">"Oral"</span> } }]
}</div>

        <div class="alert border-0 py-2 small mt-3 mb-0" style="background:#fefce8;border:1px solid #fef08a!important">
            <i class="bi bi-exclamation-triangle-fill me-2 text-warning"></i>
            An unmapped concept still returns a valid resource — but with
            <span class="mono-sm">text</span> only and no <span class="mono-sm">coding</span>. That is honest,
            not broken: it says "this is what was written, nobody has said what it means". Your importer
            should decide whether to accept, queue for review, or reject such a resource.
        </div>
    </div>
</div>

{{-- ── System-specific guides ────────────────────────────────────────────── --}}
<div class="card border shadow-sm mb-3">
    <div class="card-header bg-f8 py-2">
        <span class="fw-semibold small"><i class="bi bi-3-circle-fill me-1 text-primary"></i>Connecting specific systems</span>
    </div>
    <div class="card-body">

        <div class="accordion accordion-flush" id="sysGuides">

            {{-- OpenMRS --}}
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed py-2 small fw-semibold" type="button"
                            data-bs-toggle="collapse" data-bs-target="#g-openmrs">
                        <i class="bi bi-hospital me-2 text-primary"></i>OpenMRS
                    </button>
                </h2>
                <div id="g-openmrs" class="accordion-collapse collapse" data-bs-parent="#sysGuides">
                    <div class="accordion-body">
                        <p class="small text-muted">
                            OpenMRS speaks FHIR R4 natively through its <strong>fhir2</strong> module, so no
                            translation layer is needed — it can consume these resources directly.
                        </p>
                        <ol class="small">
                            <li class="mb-1">Install the <span class="mono-sm">fhir2</span> module in OpenMRS (Administration → Manage Modules).</li>
                            <li class="mb-1">Issue a key here with <span class="mono-sm">patient.read</span>, <span class="mono-sm">encounter.read</span>, <span class="mono-sm">condition.read</span>, <span class="mono-sm">observation.read</span> and <span class="mono-sm">medicationrequest.read</span>.</li>
                            <li class="mb-1">Configure your sync task to call <span class="mono-sm">$everything</span> per patient and map the Bundle into OpenMRS's own FHIR endpoints.</li>
                            <li>Match patients on the <strong>NIC identifier</strong> (<span class="mono-sm">http://moh.gov.lk/nic</span>) — do not match on name.</li>
                        </ol>
<div class="iop-code"><span class="c"># Pull one patient's full record, ready to POST into OpenMRS</span>
curl -H <span class="s">"Authorization: Bearer $KEY"</span> \
     <span class="s">"{{ $baseUrl }}/Patient/42/\$everything"</span> \
  | jq <span class="s">'.entry[].resource'</span></div>
                        <p class="small text-muted mt-2 mb-0">
                            Because both ends are FHIR R4, the RxNorm and ICD-10 codings survive the trip
                            intact — which is the whole reason to map them.
                        </p>
                    </div>
                </div>
            </div>

            {{-- HHIMS --}}
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed py-2 small fw-semibold" type="button"
                            data-bs-toggle="collapse" data-bs-target="#g-hhims">
                        <i class="bi bi-building me-2 text-success"></i>HHIMS
                    </button>
                </h2>
                <div id="g-hhims" class="accordion-collapse collapse" data-bs-parent="#sysGuides">
                    <div class="accordion-body">
                        <p class="small text-muted">
                            HHIMS is a PHP/MySQL system with no FHIR layer, so it needs a small bridge
                            script. It can authenticate with the simpler <span class="mono-sm">X-API-Key</span>
                            header.
                        </p>
<div class="iop-code"><span class="c">// bridge.php — pull today's visits into HHIMS</span>
<span class="k">$ch</span> = curl_init(<span class="s">"{{ $baseUrl }}/Encounter?date="</span> . date(<span class="s">'Y-m-d'</span>));
curl_setopt(<span class="k">$ch</span>, CURLOPT_HTTPHEADER, [<span class="s">"X-API-Key: "</span> . <span class="k">$key</span>]);
curl_setopt(<span class="k">$ch</span>, CURLOPT_RETURNTRANSFER, <span class="k">true</span>);

<span class="k">$bundle</span> = json_decode(curl_exec(<span class="k">$ch</span>), <span class="k">true</span>);

<span class="k">foreach</span> (<span class="k">$bundle</span>[<span class="s">'entry'</span>] <span class="k">as</span> <span class="k">$entry</span>) {
    <span class="k">$enc</span> = <span class="k">$entry</span>[<span class="s">'resource'</span>];
    <span class="k">$patientId</span> = str_replace(<span class="s">'Patient/'</span>, <span class="s">''</span>, <span class="k">$enc</span>[<span class="s">'subject'</span>][<span class="s">'reference'</span>]);
    <span class="c">// … upsert into HHIMS, matching on the patient's NIC</span>
}</div>
                        <ul class="small mt-2 mb-0">
                            <li>Page with <span class="mono-sm">_count</span> and <span class="mono-sm">page</span>; the Bundle's <span class="mono-sm">link[relation=next]</span> gives you the next URL directly.</li>
                            <li>Resolve a drug to your own dictionary via <span class="mono-sm">/Medication?code=6809</span> (the RxNorm code).</li>
                            <li>Store the NIC as your matching key — the numeric <span class="mono-sm">Patient/{id}</span> is local to OpenHIMS and means nothing in HHIMS.</li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Generic HIMS --}}
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed py-2 small fw-semibold" type="button"
                            data-bs-toggle="collapse" data-bs-target="#g-hims">
                        <i class="bi bi-diagram-2 me-2 text-secondary"></i>Any other HIS / HIMS
                    </button>
                </h2>
                <div id="g-hims" class="accordion-collapse collapse" data-bs-parent="#sysGuides">
                    <div class="accordion-body">
                        <ol class="small mb-2">
                            <li class="mb-1"><strong>Read <span class="mono-sm">/metadata</span> first.</strong> It is generated from the live configuration, so it is never out of date. Do not hard-code the resource list from this page.</li>
                            <li class="mb-1"><strong>Match on identifiers, never on names.</strong> Use the NIC (<span class="mono-sm">http://moh.gov.lk/nic</span>) or the PHN. Two patients share a name far more often than anyone expects.</li>
                            <li class="mb-1"><strong>Treat <span class="mono-sm">Patient/{id}</span> as opaque.</strong> It is OpenHIMS's internal id — stable here, meaningless elsewhere.</li>
                            <li class="mb-1"><strong>Handle uncoded concepts explicitly.</strong> Decide up front whether a resource with <span class="mono-sm">text</span> but no <span class="mono-sm">coding</span> is imported, queued or rejected.</li>
                            <li><strong>Expect <span class="mono-sm">OperationOutcome</span> on every error</strong> — 401 for a bad key, 403 for a missing scope, 404 for an unknown id, 429 when throttled. Never parse the HTTP body as HTML.</li>
                        </ol>
                        <p class="small text-muted mb-0">
                            Rate limit: <strong>300 requests/minute per key</strong>. A 429 response carries
                            <span class="mono-sm">Retry-After</span> — honour it rather than retrying in a tight loop.
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

{{-- ── Errors ────────────────────────────────────────────────────────────── --}}
<div class="card border shadow-sm">
    <div class="card-header bg-f8 py-2">
        <span class="fw-semibold small"><i class="bi bi-4-circle-fill me-1 text-primary"></i>Errors</span>
    </div>
    <div class="card-body">
        <p class="small text-muted mb-2">Every failure is a FHIR <span class="mono-sm">OperationOutcome</span>, never an HTML page:</p>
<div class="iop-code">{
  <span class="k">"resourceType"</span>: <span class="s">"OperationOutcome"</span>,
  <span class="k">"issue"</span>: [{
    <span class="k">"severity"</span>:    <span class="s">"error"</span>,
    <span class="k">"code"</span>:        <span class="s">"forbidden"</span>,
    <span class="k">"diagnostics"</span>: <span class="s">"This API key does not hold the 'condition.read' scope."</span>
  }]
}</div>
        <table class="table table-sm res-table mt-3 mb-0">
            <thead class="table-light"><tr><th style="width:70px">Status</th><th>Meaning</th></tr></thead>
            <tbody>
                <tr><td class="mono-sm">401</td><td class="small">No key, an unknown key, or a revoked/expired one.</td></tr>
                <tr><td class="mono-sm">403</td><td class="small">Valid key, but it does not hold the scope this resource needs.</td></tr>
                <tr><td class="mono-sm">404</td><td class="small">The resource id does not exist.</td></tr>
                <tr><td class="mono-sm">400</td><td class="small">A required search parameter is missing (Condition and Observation both require <span class="mono-sm">patient</span>).</td></tr>
                <tr><td class="mono-sm">429</td><td class="small">Rate limited. Honour <span class="mono-sm">Retry-After</span>.</td></tr>
            </tbody>
        </table>
    </div>
</div>
