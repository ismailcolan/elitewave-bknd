<?php
require_once __DIR__ . '/database_config.php';

class dbconnection
{

	public $connection;
	public $host;
	public $login;
	public $pass;
	public $dbname;

	public function __construct()
	{
		$this->host = EW_DB_HOST;
		$this->login = EW_DB_USER;
		$this->pass = EW_DB_PASS;
		$this->dbname = EW_DB_NAME;
		mysqli_report(MYSQLI_REPORT_OFF);
		$this->connection = @mysqli_connect($this->host, $this->login, $this->pass);
		if (!$this->connection) {
			die(mysqli_connect_error());
		}
		if (!mysqli_select_db($this->connection, $this->dbname)) {
			die(mysqli_error($this->connection) . ' in line ' . __LINE__);
		}
		return $this->connection;
	}

	function query($query, $method)
	{
		$finArr = array();
		$result = mysqli_query($this->connection, $query) or die('Error' . mysqli_error($this->connection));

		if (!$error = mysqli_error($this->connection)) {
			if ($method == 1) {
				while ($currObj == mysqli_fetch_assoc($result)) {
					$resultArray[] = $currObj;
				}
				return $resultArray;
			} elseif ($method == 2) {
				while ($reArray = mysqli_fetch_array($result)) {
					$finArr[] = $reArray;
				}
				return $finArr;
			}
		} else {
			return $error;
		}
	}

	function action_query($query, $return_insert_id = '')
	{
		$result = mysqli_query($this->connection, $query) or die('Error' . mysqli_error($this->connection));
		if ($return_insert_id != '') {
			return mysqli_insert_id($this->connection);
		}
		return true;
	}
}
?>
