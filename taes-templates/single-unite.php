<?php
$unit_id = !empty($data['unit_id']) ? $data['unit_id'] : 0;
$title = get_the_title($unit_id);
$unit_code = get_field('unit_code', $unit_id);
$plant_code = get_field('plant_code', $unit_id);
$generator_serial_no = get_field('generator_serial_no', $unit_id);
$turbine_nameplate_rating = get_field('turbine_nameplate_rating', $unit_id);
$turbine_serial_no = get_field('turbine_serial_no', $unit_id);

$report_categories = [
    'reports' => 'report',
    'om_manuals' => 'om_manual',
    'technical_bulletins' => 'technical_bulletin',
    'unit_parts_list' => 'unit_part',
    'file_share' => 'file_share'
];

$all_data = [];
foreach ($report_categories as $field_name => $data_type) {
    $reports = get_field($field_name, $unit_id);
    $all_data[$field_name] = TAES_Utils::process_reports($reports, $field_name);
}

$account_manager = get_field('account_manager', $unit_id);

$account_manager_name = !empty($account_manager) ? $account_manager->display_name : '';
$account_manager_number = !empty($account_manager) ? get_user_meta($account_manager->ID, 'phone_number', true) : '';
$account_manager_email = !empty($account_manager) ? $account_manager->user_email : '';

$technical_support_engineer = get_field('technical_support_engineer', $unit_id);

$technical_support_name = !empty($technical_support_engineer) ? $technical_support_engineer->display_name : '';
$technical_support_number = !empty($technical_support_engineer) ? get_user_meta($technical_support_engineer->ID, 'phone_number', true) : '';
$technical_support_email = !empty($technical_support_engineer) ? $technical_support_engineer->user_email : '';

?>

<style>
    .dt-buttons {
        display: none !important;
    }
</style>

<div class="units-info">
    <div class="taes-unit-wrap unit-company">
        <div class="unit-name-wrap">
            <div class="unit-name"><?php echo esc_html($title); ?></div>
            <div class="unit-company-name">Hyperlinks Media</div>
        </div>
        <div class="company-info-wrap">
            <div class="info-row-1">
                <div class="info-details">
                    <div class="info-details-head">Plant Code:</div>
                    <div class="info-details-value"><?php echo esc_html($plant_code); ?></div>
                </div>
                <div class="info-details">
                    <div class="info-details-head">Generator Serial No:</div>
                    <div class="info-details-value"><?php echo esc_html($generator_serial_no); ?></div>
                </div>
            </div>
            <div class="info-row-2">
                <div class="info-details">
                    <div class="info-details-head">Turbine Nameplate Rating:</div>
                    <div class="info-details-value"><?php echo esc_html($turbine_nameplate_rating); ?></div>
                </div>
                <div class="info-details">
                    <div class="info-details-head">Turbine Serial No:</div>
                    <div class="info-details-value"><?php echo esc_html($turbine_serial_no); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="taes-unit-wrap unit-toshiba">
        <div class="unit-name-wrap">
            <div class="unit-name">Toshiba Contact Information</div>
            <div class="unit-company-name">Toshiba Support Team</div>
        </div>
        <div class="company-info-wrap">
            <div class="info-row-1">
                <div class="info-details">
                    <div class="info-details-head">Account Manager:</div>
                    <div class="info-details-value"><?php echo $account_manager_name; ?></div>
                    <div class="info-details-value"><?php echo $account_manager_number; ?></div>
                    <div class="info-details-value"><?php echo $account_manager_email; ?></div>
                </div>
            </div>
            <div class="info-row-2">
                <div class="info-details">
                    <div class="info-details-head">Technical Support Engineer:</div>
                    <div class="info-details-value"><?php echo $technical_support_name; ?></div>
                    <div class="info-details-value"><?php echo $technical_support_number; ?></div>
                    <div class="info-details-value"><?php echo $technical_support_email; ?></div>
                </div>
                <a href="#" class="tck-btn">Create Support Ticket</a>
            </div>
        </div>
    </div>
</div>

<div class="data-tab-wrap">
    <div class="data-tab">
        <div class="button-wrap">
            <button class="tablinks" onclick="unittab(event, 'Reports')" id="defaultOpen">Reports</button>
            <button class="tablinks" onclick="unittab(event, 'O&MManuals')">O&M Manuals</button>
            <button class="tablinks" onclick="unittab(event, 'TechnicalBulletins')">Technical Bulletins</button>
            <button class="tablinks" onclick="unittab(event, 'UnitParts')">Unit Parts List</button>
            <button class="tablinks" onclick="unittab(event, 'FileShare')">File Share</button>
        </div>

        <div id="Reports" class="tabcontent">
            <?php
            echo TAES_Utils::render_top_header('reports', 'report', 'Reports');
            $re_headers = ['Select All', 'Report Name', 'Size', 'Date', ''];
            echo TAES_Utils::create_table($re_headers, $all_data['reports'], ['id' => 'report_table'], []);
            echo TAES_Utils::footerPerPage_pagination('report');
            ?>
        </div>

        <div id="O&MManuals" class="tabcontent">
            <?php
            echo TAES_Utils::render_top_header('om_manuals', 'om_manuals', 'O&M Manuals');
            $om_headers = ['Select All', 'Name', 'Size', 'Date', ''];
            echo TAES_Utils::create_table($om_headers, $all_data['om_manuals'], ['id' => 'om_manuals_table'], []);
            echo TAES_Utils::footerPerPage_pagination('om_manuals');
            ?>
        </div>

        <div id="TechnicalBulletins" class="tabcontent">
            <?php
            echo TAES_Utils::render_top_header('technical_bulletins', 'technical_bulletins', 'Technical Bulletins');
            $tb_headers = ['Select All', 'Name', 'Status', 'Status Date', 'Size', 'Date', ''];
            echo TAES_Utils::create_table($tb_headers, $all_data['technical_bulletins'], ['id' => 'technical_bulletins_table'], []);
            echo TAES_Utils::footerPerPage_pagination('technical_bulletins');
            ?>
        </div>

        <div id="UnitParts" class="tabcontent">
            <?php
            echo TAES_Utils::render_top_header('unit_parts_list', 'unit_parts_list', 'Unit Parts');
            $up_headers = ['Select All', 'Name', 'Size', 'Date', ''];
            echo TAES_Utils::create_table($up_headers, $all_data['unit_parts_list'], ['id' => 'unit_parts_list_table'], []);
            echo TAES_Utils::footerPerPage_pagination('unit_parts_list');
            ?>
        </div>

        <div id="FileShare" class="tabcontent">
            <?php
            echo TAES_Utils::render_top_header('file_share', 'file_share', 'File Share', 'Share A File');
            $fs_headers = ['Select All', 'Name', 'Size', 'Date', ''];
            echo TAES_Utils::create_table($fs_headers, $all_data['file_share'], ['id' => 'file_share_table'], []);
            echo TAES_Utils::footerPerPage_pagination('file_share');
            ?>
        </div>
    </div>

    <div class="temp_hidden">
        <?php
        foreach ($report_categories as $key => $value) {
            echo "<input type='hidden' class='{$key}-urls' name='$key' />";
        }
        ?>
    </div>
</div>

<script>
    function unittab(evt, typepage) {
        var i, tabcontent, tablinks;
        tabcontent = document.getElementsByClassName("tabcontent");
        for (i = 0; i < tabcontent.length; i++) {
            tabcontent[i].style.display = "none";
        }
        tablinks = document.getElementsByClassName("tablinks");
        for (i = 0; i < tablinks.length; i++) {
            tablinks[i].className = tablinks[i].className.replace(" active", "");
        }
        document.getElementById(typepage).style.display = "block";
        evt.currentTarget.className += " active";
    }

    document.getElementById("defaultOpen").click();

    function collectSelectedUrls(triggerElement) {
        var type = triggerElement.getAttribute('data-type');
        var hiddenField = document.querySelector(`.temp_hidden [name="${type}"]`);
        var selectedUrls = hiddenField ? hiddenField.value.split(',') : [];
        if (selectedUrls.length === 0) {
            alert('Please select at least one item to download.');
            return; // Stop function execution
        }
        return JSON.stringify(selectedUrls);
    }

    function handleAfterRequest(event) {
        console.log(event);
    }
</script>