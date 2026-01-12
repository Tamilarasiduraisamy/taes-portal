<?php
$unit_id = !empty($data['unit_id']) ? $data['unit_id'] : 0;
$title = get_the_title($unit_id);
// $title =  get_field('unit_name',$unit_id);


// Basic unit information
$unit_code = get_post_meta($unit_id, 'unit_code', true);
$plant_code = get_post_meta($unit_id, 'plant_name', true);

$generator_serial_no = get_post_meta($unit_id, 'generator_so', true);
$turbine_nameplate_rating = get_post_meta($unit_id, 'rated_output', true);
$turbine_serial_no = get_post_meta($unit_id, 'turbine_serial_no', true);
// $technical_support_engineer = get_post_meta($unit_id, 'technical_support_engineer', true);


// Define CPT relationships with correct post types
$report_categories = [
    'reports' => 'outage-report',
    'om_manuals' => 'oemmanual',
    'technical_bulletins' => 'technical-bulletin',
    'unit_parts_list' => 'unit-parts-list',
    'file_share' => 'file-share'
];

$all_data = [];

// Get account manager and technical support engineer info
$account_manager_id = get_post_meta($unit_id, 'account_manager', true);

$account_manager_unitassigned = get_field('account_manager', $unit_id);
$technical_support_engineer = get_field('technical_support_engineer', $unit_id);
// print_r($technical_support_engineer);
$technical_support_engineer_id = get_post_meta($unit_id, 'technical_support_engineer', true);
$account_manager = get_user_by('id', $account_manager_id);
// echo '<pre>';
// print_r($account_manager->ID);
// echo '</pre>';
            $first_name = get_user_meta($account_manager->ID, 'first_name', true);
            $last_name = get_user_meta($account_manager->ID, 'last_name', true);
             if (!empty($first_name) || !empty($last_name)) {
                $full_name = trim($first_name . ' ' . $last_name);
            } else {
                $full_name = $user->display_name;
            }
 $technical_support_engineer = get_user_by('id', $technical_support_engineer_id);
// // $technical_support_engineer = get_user_by('id', $technical_support_engineer_id);
//  print_R($technical_support_engineer);

$account_manager_name = $account_manager ? $account_manager->display_name : '';
$account_manager_number = $account_manager ? get_user_meta($account_manager->ID, 'phone_number', true) : '';
$account_manager_email = $account_manager ? $account_manager->user_email : '';

$technical_support_name = $technical_support_engineer ? $technical_support_engineer->display_name : '';
$technical_support_number = $technical_support_engineer ? get_user_meta($technical_support_engineer->ID, 'phone_number', true) : '';
$technical_support_email = $technical_support_engineer ? $technical_support_engineer->user_email : '';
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
            <!-- <div class="unit-company-name">Hyperlinks Media</div> -->
        </div>
        <div class="company-info-wrap">
            <div class="info-row-1">
                <div class="info-details">
                    <div class="info-details-head">Owner:</div>
                    <div class="info-details-value"><?php echo esc_html($plant_code); ?></div>
                </div>
                <div class="info-details">
                    <div class="info-details-head">Generator Serial No:</div>
                    <div class="info-details-value"><?php echo esc_html($generator_serial_no); ?></div>
                </div>
            </div>
            <div class="info-row-2">
                <div class="info-details">
                    <div class="info-details-head"> Rating:</div>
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
                    <div class="info-details-head testtt">Account Manager:</div>
                    <!-- <div class="info-details-value"><?php echo $account_manager_name; ?></div> -->
                    <div class="info-details-value"><?php echo $full_name; ?></div>
                    <div class="info-details-value"><?php echo $account_manager_number; ?></div>
                    <div class="info-details-value"><?php echo $account_manager_email; ?></div>
                </div>
            </div>
            <div class="info-row-2">
                <div class="info-details">
                    <div class="info-details-head">Technical Support Engineer:</div>
                   <?php  $technical_support_engineers = get_field('technical_support_engineer', $unit_id);

if (!empty($technical_support_engineers)) {
    // Ensure it's always treated as an array
    if (!is_array($technical_support_engineers)) {
        $technical_support_engineers = [$technical_support_engineers];
    }

    foreach ($technical_support_engineers as $user) { 

         $first_name = get_user_meta($user->ID, 'first_name', true);
            $last_name = get_user_meta($user->ID, 'last_name', true);
             if (!empty($first_name) || !empty($last_name)) {
                $full_name = trim($first_name . ' ' . $last_name);
            } else {
                $full_name = $user->display_name;
            }
        ?>
 <!-- <div class="info-details-value"><?php   //echo esc_html($user->display_name); ?></div> -->
 <div class="info-details-value"><?php   echo esc_html($full_name); ?></div>
 <div class="info-details-value"><?php   echo esc_html($user->user_email); ?></div>
                   
    <?php 
        
    }
} else {
    echo '<em>No engineer assigned</em>';
}
?>
</div>
                <!-- <a href="/dashboard/my-tickets/?new-ticket" class="tck-btn">Create Support Ticket</a> -->
                 <a  class="tck-btn" href="<?php echo home_url(); ?>/dashboard/my-tickets/?new-ticket&unit_id=<?php echo $unit_id; ?>">
    Create Support Ticket
</a>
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
            <?php include_once 'single-unit/unit-reports.php'; ?>
        </div>

        <div id="O&MManuals" class="tabcontent">
            <?php include_once 'single-unit/unit-om-manuals.php'; ?>
        </div>

        <div id="TechnicalBulletins" class="tabcontent">
            <?php include_once 'single-unit/unit-technical-bulletins.php'; ?>
        </div>

        <div id="UnitParts" class="tabcontent">
            <?php include_once 'single-unit/unit-parts-list.php'; ?>
        </div>

        <div id="FileShare" class="tabcontent">
            <?php include_once 'single-unit/unit-file-share.php'; ?>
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
<!-- Include required libraries -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js"></script>
<!-- Include DataTables functionality -->
<script src="<?php echo get_stylesheet_directory_uri(); ?>/assets/js/unit-tables.js"></script>
