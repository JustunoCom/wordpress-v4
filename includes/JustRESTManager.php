<?php

namespace Integrations;

require_once dirname(__FILE__) . '/integrations/JustWooCommerce.php';

if (!class_exists('ju4_JustRESTManager')) {
    class ju4_JustRESTManager
    {
        public $JustWooService = null;

        public function __construct()
        {
            $this->JustWooService = new ju4_JustWooCommerce();
        }

        /**
         * Request types that may be served without the sync token.
         *  - cart: returns only the requesting visitor's own session cart.
         *  - product-single: returns only published, publicly visible products
         *    (see ju4_JustWooCommerce::getSingleProduct).
         */
        private static $publicTypes = ['cart', 'product-single'];

        public function verifyWooCommerceToken($headers)
        {
            $type = isset($_GET['type']) ? (string) $_GET['type'] : '';
            if (in_array($type, self::$publicTypes, true)) {
                return true;
            }

            $expected = get_option('ju4_justuno_woocommerce_token');
            // Never authenticate against a missing or empty token.
            if (!is_string($expected) || $expected === '') {
                return false;
            }

            $header = '';
            if (!empty($headers['HTTP_AUTHORIZATION'])) {
                $header = (string) $headers['HTTP_AUTHORIZATION'];
            } else if (!empty($headers['REDIRECT_HTTP_AUTHORIZATION'])) {
                $header = (string) $headers['REDIRECT_HTTP_AUTHORIZATION'];
            }
            $provided = trim(preg_replace('/^Bearer\s+/i', '', $header));
            if ($provided === '') {
                return false;
            }

            return hash_equals($expected, $provided);
        }

        public function entertainCall()
        {
            try {
                try {
                    $request = $_GET;
                    if (!isset($request['type'])) {
                        $request['type'] = '';
                    }
                    $data = [];
                    $isVerifiedToken = $this->verifyWooCommerceToken($_SERVER);
                    if ($isVerifiedToken === true) {
                        if ($request['type'] === 'verbose') {
                            $this->getVerboseData($request);
                            http_response_code(200);
                            exit;
                        }

                        if ($request['type'] === 'discount') {
                            $return = $this->applyDiscountData();
                            if ($return === false) {
                                header("HTTP/1.1 401 Unauthorized");
                                echo json_encode(['message' => 'Invalid Code.']);
                                exit;
                            } else {
                                $data = ['message' => 'Cuopon Applied successfully.'];
                            }
                        } else if ($request['type'] === 'cart') {
                            $data = $this->getCartData();
                        } else if ($request['type'] === 'order') {
                            $data = $this->getOrderData($request);
                        } else if ($request['type'] === 'product-single') {
                            $data = $this->getSingleProduct($request);
                        } else {
                            $data = $this->getProductData($request);
                        }
                        $data = $this->array_filter_recursive($data);
                        http_response_code(200);
                        echo json_encode($data);
                        exit;
                    }
                    header("HTTP/1.1 401 Unauthorized");
                    echo json_encode(['message' => 'Invalid token.']);
                    exit;
                } catch (\Exception $e) {
                    $this->respondServerError();
                }
            } catch (\Error $e) {
                $this->respondServerError();
            }
        }

        private function respondServerError()
        {
            // Never echo exception details: they expose server paths and internals.
            http_response_code(500);
            echo json_encode(['message' => 'Internal error.']);
            exit;
        }

        public function getVerboseData($data)
        {
            if (class_exists('woocommerce')) {
                return $this->JustWooService->getVerboseData($data);
            }
        }

        public function getProductData($data)
        {
            if (class_exists('woocommerce')) {
                return $this->JustWooService->getProductData($data);
            }
            header("HTTP/1.1 401 Unauthorized");
            echo json_encode(['message' => 'No Ecommerce plugin such as WooCommerce is active.']);
            exit;
        }

        public function getOrderData($data)
        {
            if (class_exists('woocommerce')) {
                return $this->JustWooService->getOrderData($data);
            }
            header("HTTP/1.1 401 Unauthorized");
            echo json_encode(['message' => 'No Ecommerce plugin such as WooCommerce is active.']);
            exit;
        }

        public function applyDiscountData()
        {
            if (class_exists('woocommerce')) {
                return $this->JustWooService->applyDiscountData($_GET);
            }
            header("HTTP/1.1 401 Unauthorized");
            echo json_encode(['message' => 'No Ecommerce plugin such as WooCommerce is active.']);
            exit;
        }

        public function getCartData()
        {
            if (class_exists('woocommerce')) {
                return $this->JustWooService->getCartData();
            }
            header("HTTP/1.1 401 Unauthorized");
            echo json_encode(['message' => 'No Ecommerce plugin such as WooCommerce is active.']);
            exit;
        }

        public function getSingleProduct($data)
        {
            if (class_exists('woocommerce')) {
                $product = $this->JustWooService->getSingleProduct(isset($data["id"]) ? $data["id"] : 0);
                if ($product === null) {
                    http_response_code(404);
                    echo json_encode(['message' => 'Product not found.']);
                    exit;
                }
                return $product;
            }
            header("HTTP/1.1 401 Unauthorized");
            echo json_encode(['message' => 'No Ecommerce plugin such as WooCommerce is active.']);
            exit;
        }

        public function getConversionTrackingCodes()
        {
            if (class_exists('woocommerce')) {
                return $this->JustWooService->getConversionTrackingCodes();
            }
        }

        public function array_filter_recursive($input)
        {
            foreach ($input as &$value) {
                if (is_array($value)) {
                    $value = $this->array_filter_recursive($value);
                }
            }

            return array_filter($input);
        }
    }
}
