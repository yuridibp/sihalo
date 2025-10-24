<?php

	class Tampilan_utama extends CI_Controller
	{
		
		function index()
		{
			$data = '';
			$this->template->load('template', 'dashboard', $data);
		}

	}

?>