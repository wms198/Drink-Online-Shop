<?php
// Defaults are for a local XAMPP setup; set the environment variables to change them.
$servername = getenv('DB_HOST') ?: "localhost";
$username = getenv('DB_USER') ?: "root";
$password = getenv('DB_PASSWORD') ?: "";
$database = getenv('DB_NAME') ?: "drink";
$port = (int) (getenv('DB_PORT') ?: 3306);

// Create connection
$conn = new mysqli($servername, $username, $password, $database, $port);

// Check connection
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}
error_log("DB connected");

// Runs a query with its values kept separate from the SQL, so user input can never change the query.
// Returns the rows for a SELECT and true for INSERT, UPDATE and DELETE.
function run_query($conn, $sql, $params = array())
{
  $stmt = $conn->prepare($sql);
  $stmt->execute($params);
  $result = $stmt->get_result();
  return $result === false ? true : $result;
}

function add_to_cart($conn, $user_id, $prodcutId, $amount, $is_total = false)
{
  //$id=orderId
  //$basket = array('id' => 0, 'items' => array(), 'total_items' => 0, 'total_price' => 0);
  $b = get_or_create_basket($conn, $user_id);
  if ($amount != 0) {
    $new_item = true;
    foreach ($b['items'] as $i) {
      if ($prodcutId == $i['id']) {
        $new_amount= $amount + $i["amount"];
        if($is_total){
          $new_amount= $amount;
        }
        $new_item = false;
        run_query($conn, "UPDATE `OrderDetail` SET amount = ? WHERE orderId = ? and productId = ?", [$new_amount, $b['id'], $i['id']]);
      }
    }
    if ($new_item) {
      run_query($conn, "INSERT INTO `OrderDetail` (orderId, productId, amount) VALUES (?, ?, ?)", [$b['id'], $prodcutId, $amount]);
    }
  } else if($is_total) {
    run_query($conn, "DELETE FROM `OrderDetail` WHERE orderId = ? and productId = ?", [$b['id'], $prodcutId]);
  }
  $b = get_or_create_basket($conn, $user_id);
  return $b;
}


function get_or_create_basket($conn, $user_id)
{
  $basket = array('id' => 0, 'items' => array(), 'total_items' => 0, 'total_price' => 0);

  if ($user_id == 0) {
    $result = run_query($conn, "SELECT id FROM `Order` where userId is null and sessionId = ?", [session_id()]); // not logged in
  } else {
    $result = run_query($conn, "SELECT id FROM `Order` where orderDate is null and userId = ?", [$user_id]); // logged in
  }
  if ($result->num_rows == 0) {
    $basket_id = create_basket($conn, $user_id);
    $basket['id'] = $basket_id;
    return $basket;
  }
  $basket['id'] = $result->fetch_assoc()['id'];
  $result = run_query($conn, "SELECT d.amount, p.* , d.amount * p.price as totalPrice FROM OrderDetail as d join Product as p on d.productId = p.id where d.orderId = ?", [$basket['id']]);

  while ($i = $result->fetch_assoc()) {

    array_push($basket['items'], $i);
    $basket['total_items'] += $i['amount'];
    $basket['total_price'] += $i['totalPrice'];
  }
  return $basket;
}

function create_basket($conn, $user_id)
{
  if ($user_id == 0) {
    run_query($conn, "INSERT INTO `Order` (sessionId) VALUES (?)", [session_id()]);
  } else {
    run_query($conn, "INSERT INTO `Order` (userId, sessionId) VALUES (?, ?)", [$user_id, session_id()]);
  }
  return $conn->insert_id;
}

function sign_up($conn, $email, $password)
{
  $pw_hash = password_hash($password, PASSWORD_DEFAULT);
  try {
    run_query($conn, "INSERT INTO `User` (email, password) VALUES (?, ?)", [$email, $pw_hash]);
  } catch (mysqli_sql_exception $e) { // for example: the email is already registered
    error_log("Sign up failed: " . $e->getMessage());
    return 0;
  }
  $user_id = $conn->insert_id;
  $_SESSION['user_id'] = $user_id;
  $_SESSION['wrong_pw'] = 0;
  merge_baskets($conn, $user_id);
  return $user_id;
}

function login($conn, $email, $password)
{
  $result = run_query($conn, "SELECT id, firstName, password from `User` where email = ?", [$email]);
  if ($result->num_rows == 0) {
    return 0;
  }
  $user = $result->fetch_assoc();
  if (password_verify($password, $user['password'])) {
    $_SESSION['user_id'] = intval($user['id']);
    $_SESSION['firstName'] = $user['firstName'];
    $_SESSION['user_is_logged_id'] = true;
    $_SESSION['wrong_pw'] = 0;
    merge_baskets($conn, $user['id']);
    return $user['id'];
  } else {
    return 0;
  }
}

function merge_baskets($conn, $user_id){
  $basket_not_logged_in = get_or_create_basket($conn, 0);
  foreach($basket_not_logged_in['items'] as $i){
    #error_log("Adding: " . $i['id'] . " - ". $i['amount']. " for basket: ". $basket_of_logged_in_user['id']);
    add_to_cart($conn, $user_id, $i['id'], $i['amount']);
  };
  clear_basket($conn, $basket_not_logged_in['id']);
}

function clear_basket($conn, $basket_id){
  run_query($conn, "DELETE FROM `OrderDetail` WHERE orderId = ?", [$basket_id]);
}

function user_info($conn, $user_id, $firstName, $lastName, $company, $street, $city, $country, $postcode, $telefone)
{
  return run_query(
    $conn,
    "UPDATE `User` SET firstName = ?, lastName = ?, company = ?, street = ?, city = ?, country = ?, postcode = ?, telefone = ? WHERE id = ?",
    [$firstName, $lastName, $company, $street, $city, $country, $postcode, $telefone, $user_id]
  );
}

function get_user_info($conn, $user_id){
  $info = run_query($conn, "SELECT * FROM `User` where id = ?", [$user_id]);
  if ($info->num_rows != 0){
    return $info->fetch_assoc(); 
  }
  if($info->num_rows == 0){
    echo "Please sign up first.";  
  }
}




function get_img_src($p)
{
  return "media/product/DRINK/" . $p['image'];
}

function get_img($p)
{
  return '<img class="product-image" src="' . get_img_src($p) . '" alt="' . $p['productName'] . '">';
}


function make_basket_final($conn, $user_id)
{
  $basket = get_or_create_basket($conn, $user_id);
  return run_query($conn, "UPDATE `Order` SET orderDate = NOW() WHERE id = ?", [$basket["id"]]);
}

// Makes text safe to print inside HTML.
function e($text)
{
  return htmlspecialchars($text ?? "", ENT_QUOTES);
}
