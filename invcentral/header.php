<header>
	<div id='head'>
		<span class="d-flex">
			<i id='shrinkToggle' class='bi bi-list'></i> 
			<a href="dashboard.php"><h2>Central Dashboard</h2></a>
		</span>

		<span style="font-size: 21px;padding-right: 20px;">
			<a href="profile.php">
				<i class='bi bi-person-circle me-2'></i> 
				<?= $_SESSION['u_name'] ?>
			</a>
		</span>
	</div>
	<nav>
		<a href='dashboard.php'><i class='bi bi-speedometer'></i><span> Dashboard</span></a>
		<?php if(in_array(2, $_SESSION['u_role'])){  ?>
			<a href='erpvsscan.php'><i class='bi bi-search'></i><span> ERP Vs Scan</span></a>
		<?php } ?>
		<?php if(in_array(3, $_SESSION['u_role'])){  ?>
			<a href='serialscans.php'><i class='bi bi-search'></i><span> Serial scans</span></a>
		<?php } ?>
		<!-- <a href='manager_tests.php'><i class='bi bi-list'></i><span> Pending Test invoices</span></a> -->
		
		<?php if($_SESSION['admin']) { ?>
		
			<li class='dropupdiv'>

				<span class='dropup' style="display: flex">
	                <a > 
	                	<span>
	                		<img width="20" src='images/settings.png'> 
	                    	<span>Settings</span>
	                	</span>
	                    
	                    <i class='bi bi-caret-down-fill daction ' ></i>
	                </a>
	            </span>

	            <ul class='navdopdown' id='dropsettings'>

	            	<a id='users' href='configuration-staffs.php'><i class='bi bi-person'></i><span> Users</span></a>

	            	
					<a id='roles' href='configuration-roles.php'><i class='bi bi-person'></i><span> Roles</span></a>
				</ul>
			</li>
		<?php } ?>

		<a href='postfolder/logout.php'><i class='bi bi-box-arrow-right'></i><span>  Log out</span></a>

	</nav>
</header>
<span id='file' style='display:none'><?php echo str_replace('/','',strrchr($_SERVER['SCRIPT_NAME'],'/'));?></span>
