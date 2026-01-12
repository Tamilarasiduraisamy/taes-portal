<?php
$htmx_url = Utils::htmx_ajax_url([
    'action' => 'create_taes_tt_term',

])

?>
<div class="taes-container taes-types">
    <div id="createTaesTaxonomy">
        <div id="createTaesTaxonomyForm">
            <h1>Create New Ticket Type</h1>
            <form hx-post="<?php echo esc_url($htmx_url); ?>"
                hx-target="#taes-support-type-items"
                hx-on::after-request="this.reset()"
                hx-swap="innerHTML">

                <div class="form-control">
                    <label for="taxonomyName">Ticket Type Name:</label>
                    <input type="text" id="taxonomyName" name="taxonomy_name" maxlength="100" required>
                    <h5 style="margin-top:-2px;">100 letters to be accepted the ticket type field</h5>
                </div>
                <div class="form-control">
                    <label for="taxonomyDescription">Description (optional):</label>
                    <textarea id="taxonomyDescription" name="taxonomy_description"></textarea>
                </div>

                <button type="submit">Add Ticket Type</button>
            </form>
        </div>
        <!-- Response messages will be displayed here -->
        <div id="taes-support-type-items">
            <?php echo $types; ?>
            <!-- Taxonomy items will be dynamically added here -->
        </div>
    </div>

</div>

<script>
    function editFromValues(event) {
        let taxonomy = JSON.parse(event.detail.xhr.response)
        let {
            term_name,
            description
        } = taxonomy.data

        // Update the form inputs with the values from the taxonomy object
        document.getElementById('taxonomyName').value = term_name
        document.getElementById('taxonomyDescription').value = description
    }
</script>
<style>
    button {
    cursor: pointer;
}
h1{
margin-bottom:15px !important;
}
h2, h3 {
    font-weight: 500;
    font-size: 20px;
    font-family: Arial, sans-serif;
}
h1.title {
    margin-bottom: 0 !important;
}
    </style>