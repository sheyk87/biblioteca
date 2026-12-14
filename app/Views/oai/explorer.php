<div class="container section-pad">
    <nav class="breadcrumbs"><a href="<?= e(url('/')) ?>">Inicio</a> / <span>OAI-PMH 2.0</span></nav>

    <div class="card">
        <h1>Explorador de Interoperabilidad OAI-PMH 2.0</h1>
        <p class="muted">Punto de cosecha estándar para Google Scholar, SNRD (Sistema Nacional de Repositorios Digitales), OpenAIRE y BASE.</p>
        <p>Endpoint XML base: <code><?= e($oaiEndpoint) ?></code></p>

        <div class="actions-row mt-md">
            <button type="button" class="btn btn-primary btn-sm oai-test-btn" data-verb="Identify">Identify</button>
            <button type="button" class="btn btn-outline btn-sm oai-test-btn" data-verb="ListMetadataFormats">ListMetadataFormats</button>
            <button type="button" class="btn btn-outline btn-sm oai-test-btn" data-verb="ListSets">ListSets</button>
            <button type="button" class="btn btn-outline btn-sm oai-test-btn" data-verb="ListIdentifiers&metadataPrefix=oai_dc">ListIdentifiers</button>
            <button type="button" class="btn btn-outline btn-sm oai-test-btn" data-verb="ListRecords&metadataPrefix=oai_dc">ListRecords (oai_dc)</button>
            <a href="<?= e(url('/oai?verb=ListRecords&metadataPrefix=oai_dc')) ?>" target="_blank" class="btn btn-accent btn-sm">Abrir XML directo ↗</a>
        </div>

        <pre id="oaiXmlOutput" class="xml-preview mt-md">Seleccione un verbo OAI-PMH para inspeccionar la respuesta XML en vivo...</pre>
    </div>
</div>
