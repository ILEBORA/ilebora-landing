<?php
namespace Ilebora;

class BoraRouter{
     
    protected $namedRoutes = [];
    protected $routes = [];
    protected $shouldSave = false; // Flag to control saving
    protected $cachedRoutes;

    protected $matchTypes = [
        'i'     => '[0-9]++',
        'v'     => '[0-9A-Za-z._]++',
        'a'     => '[0-9A-Za-z._-]++',
        'ah'    => '[0-9A-Za-z#]++',
        'h'     => '[0-9A-Fa-f]++',
        '*'     => '.+?',
        '**'    => '.++',
        ''      => '[^/\.]++',
        'l'     => '[A-Za-z0-9-_#]++',
        'itm'   => '[A-Za-z0-9-_&=#]++',
        'p'     => '[A-Za-z0-9-_.%20]++',
        'spc'   => '[A-Za-z0-9-_&=# .%20]++',
        'slugPath' => '.*',
    ];

    public $treeFile = '.logs/.routes';
    protected $routeUsage = []; // Track route usage counts
    protected $usageFile = '.logs/.routeUsage';

    //Optimization
    protected $cacheThreshold = 5;


    public function __construct( $routes = array(), $basePath = '', $matchTypes = array(), $treeFile = '.logs/.routes' ) {
		$this->addRoutes($routes);
		// $this->setBasePath($basePath);
		// $this->addMatchTypes($matchTypes);

        if(file_exists($treeFile)){
            $this->treeFile = $treeFile;
            $serializedTree = file_get_contents($treeFile);
            $this->routes = unserialize($serializedTree);
        }

        $this->basePath = '/' . trim($basePath, '/');

        if ($this->basePath === '/') {
            $this->basePath = '';
        }
	}

    protected function routerLog($message, $data = null)
    {
        $logFile = dirname($this->treeFile) . '/router.log';

        $directory = dirname($logFile);

        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $line = '[' . date('Y-m-d H:i:s') . '] [ROUTER] ' . $message;

        if ($data !== null) {
            $line .= ' | ' . print_r($data, true);
        }

        $line .= PHP_EOL;

        file_put_contents(
            $logFile,
            $line,
            FILE_APPEND
        );
    }

    public function addRoutes($routes){
		if(!is_array($routes) && !$routes instanceof \Traversable) {
			throw new \Exception('Routes should be an array or an instance of Traversable');
		}
		foreach($routes as $route) {
			call_user_func_array(array($this, 'map'), $route);
		}

        // Save the routing tree after adding all routes
        $this->commit();
	}

    public function map($method, $route, $target, $name = null) {

        $this->addRoute($method, $route, $target, $name);

		return;
	}

    public function addRoute($method, $path, $target, $name = null)
    {
        $methods = explode('|', $method);

        foreach ($methods as $method) {

            $method = strtoupper(trim($method));

            if ($method === '') {
                continue;
            }

            if (!isset($this->routes[$method])) {
                $this->routes[$method] = [];
            }


            // ----------------------------------------------
            // ROOT
            // ----------------------------------------------

            if ($path === '/' || $path === '') {

                $this->routes[$method]['@'] = $target;

                if (!($target instanceof \Closure)) {
                    $this->shouldSave = true;
                }

                continue;
            }


            // ----------------------------------------------
            // PATH
            // ----------------------------------------------

            $pathParts = explode(
                '/',
                trim($path, '/')
            );

            $node = &$this->routes[$method];


            foreach ($pathParts as $part) {

                // Parameter
                if (
                    strlen($part) >= 2 &&
                    $part[0] === '{' &&
                    $part[strlen($part) - 1] === '}'
                ) {

                    $param = substr($part, 1, -1);

                    $parts = explode(':', $param, 2);

                    $paramName = $parts[0];
                    $matchType = $parts[1] ?? null;


                    if (!isset($node['{param}'])) {
                        $node['{param}'] = [];
                    }


                    if (!isset($node['{param}'][$paramName])) {
                        $node['{param}'][$paramName] = [];
                    }


                    $node['{param}'][$paramName]['matchType'] = $matchType;

                    $node = &$node['{param}'][$paramName];

                    continue;
                }


                // Static segment
                if (!isset($node[$part])) {
                    $node[$part] = [];
                }

                $node = &$node[$part];
            }


            $node['@'] = $target;


            if ($name !== null) {
                $node['#'] = $name;
            }


            // Only serializable targets go into the route cache
            if (!($target instanceof \Closure)) {
                $this->shouldSave = true;
            }
        }


        if ($this->shouldSave) {
            $this->commit();
        }

        return $this;
    }

    public function addRouteO($method, $path, $target, $name = null) {

         // Root route
        if ($path === '/') {

            if (!isset($this->routes[$method])) {
                $this->routes[$method] = [];
            }

            $this->routes[$method]['@'] = $target;

            $this->saveRoutingTreeToFile($this->treeFile);

            return;
        }

        // Split the methods by '|' if multiple methods are specified
        $methods = explode('|', $method);
    
        foreach ($methods as $method) {
            $method = trim($method); // Remove any extra whitespace
    
            // Check if the route already exists to prevent duplication
            if (isset($this->routes[$method][$path])) {
                continue; // Skip if route exists for this method
            }
    
            $pathParts = explode('/', trim($path, '/'));
    
            if (!empty($pathParts) && !empty($path)) {
                $node = &$this->routes[$method];
                
                foreach ($pathParts as $part) {
                    if ($path === '/') {
                        $param = substr($part, 1, -1);
                        $node['{param}'] = [];
                    } elseif ($part[0] === '{' && $part[strlen($part) - 1] === '}') {
                        // This part is a parameter, extract parameter name and match type
                        // $param = substr($part, 1, -1);
                        // list($paramName, $matchType) = explode(':', $param, 2);
                        $param = substr($part, 1, -1);
                        $parts = explode(':', $param, 2);
                        $paramName = $parts[0];
                        $matchType = $parts[1] ?? null; // null if not provided
                        if (!isset($node['{param}'])) {
                            $node['{param}'] = [];
                        }
                        if (!isset($node['{param}'][$paramName])) {
                            $node['{param}'][$paramName] = [];
                        }
                        // Store match type along with parameter name
                        $node['{param}'][$paramName]['matchType'] = $matchType;
                        $node = &$node['{param}'][$paramName];
                        continue;
                    }
                    if (!isset($node[$part])) {
                        $node[$part] = [];
                    }
                    $node = &$node[$part];
                }
            }
    
            $node['@'] = $target;
    
            // Set the flag to true when adding a route
            $this->shouldSave = true;
        }
    
        // Serialize and store the updated routing tree in a file
        $this->commit();
    }
    

 

    public function commit() {
        if ($this->shouldSave) {
            $this->saveRoutingTreeToFile($this->treeFile);
            $this->shouldSave = false; // Reset the flag
        }
    }

    private $basePath = '';

    public function match($requestUrl = null, $requestMethod = null)
    {
        // $log = function ($message, $data = null) {
        //     $line = '[ROUTER] ' . $message;

        //     if ($data !== null) {
        //         $line .= ' | ' . print_r($data, true);
        //     }

        //     error_log($line);
        // };


        $this->routerLog('========== MATCH START ==========');


        // --------------------------------------------------
        // REQUEST URL
        // --------------------------------------------------

        if ($requestUrl === null) {
            $requestUrl = $_SERVER['REQUEST_URI'] ?? '/';
        }

        $this->routerLog('Initial request URL', $requestUrl);


        // Strip base path
        $requestUrl = substr(
            $requestUrl,
            strlen($this->basePath)
        );

        $this->routerLog('After base path removal', $requestUrl);


        // Remove query string
        if (($strpos = strpos($requestUrl, '?')) !== false) {

            $requestUrl = substr(
                $requestUrl,
                0,
                $strpos
            );

            $this->routerLog('After query string removal', $requestUrl);
        }


        // Request method
        if ($requestMethod === null) {
            $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        }

        $requestMethod = strtoupper($requestMethod);

        $this->routerLog('Request method', $requestMethod);


        // --------------------------------------------------
        // PROJECT FIELD
        // --------------------------------------------------

        $projectField =
            $_SERVER['PRJCTFLD']
            ?? ($_ENV['PRJCTFLD'] ?? '');

        $this->routerLog('Project field', $projectField);


        if ($projectField !== '') {

            $requestUrl = str_replace(
                $projectField,
                '',
                $requestUrl
            );

            $this->routerLog(
                'After project field removal',
                $requestUrl
            );
        }


        // --------------------------------------------------
        // NORMALIZE PATH
        // --------------------------------------------------

        $requestUrl = '/' . trim(
            $requestUrl,
            '/'
        );

        $pathParts = explode(
            '/',
            trim($requestUrl, '/')
        );


        $this->routerLog('Normalized URL', $requestUrl);
        $this->routerLog('Path parts', $pathParts);


        // --------------------------------------------------
        // METHOD ROUTES
        // --------------------------------------------------

        if (!isset($this->routes[$requestMethod])) {

            $this->routerLog(
                'NO METHOD ROUTES FOUND',
                $requestMethod
            );

            $this->routerLog('Available methods', array_keys($this->routes));
            $this->routerLog('========== MATCH END ==========');

            return false;
        }


        $node   = &$this->routes[$requestMethod];
        $params = [];


        $this->routerLog(
            'Starting route tree',
            $this->routes[$requestMethod]
        );


        // --------------------------------------------------
        // ROOT ROUTE
        // --------------------------------------------------

        if ($requestUrl === '/') {

            $this->routerLog('ROOT ROUTE detected');

            if (isset($node['@'])) {

                $matchedRoute = $node['@'];

                $this->routerLog(
                    'ROOT ROUTE matched',
                    $matchedRoute
                );

                $this->saveRouteUsageData($matchedRoute);

                return [
                    'target' => $matchedRoute,
                    'params' => []
                ];
            }

            $this->routerLog('ROOT ROUTE has no target');
            $this->routerLog('========== MATCH END ==========');

            return false;
        }


        // --------------------------------------------------
        // GREEDY BASE ROUTE
        // --------------------------------------------------

        if (!empty($pathParts)) {

            $first = $pathParts[0];

            $this->routerLog(
                'Checking greedy base route',
                $first
            );


            if (
                isset(
                    $this->routes[$requestMethod][$first]['{param}']
                )
            ) {

                foreach (
                    $this->routes[$requestMethod][$first]['{param}']
                    as $paramName => $paramData
                ) {

                    $this->routerLog(
                        'Greedy parameter candidate',
                        [
                            'param' => $paramName,
                            'data'  => $paramData
                        ]
                    );


                    if (
                        ($paramData['matchType'] ?? null)
                        === 'slugPath'
                    ) {

                        // URL exactly matches the base
                        if (count($pathParts) === 1) {

                            $matchedRoute =
                                $paramData['@'] ?? null;


                            if ($matchedRoute) {

                                $this->routerLog(
                                    'GREEDY BASE ROUTE MATCHED',
                                    [
                                        'route' => $matchedRoute,
                                        'param' => $paramName,
                                        'value' => ''
                                    ]
                                );

                                $this->saveRouteUsageData(
                                    $matchedRoute
                                );

                                return [
                                    'target' => $matchedRoute,
                                    'params' => [
                                        $paramName => ''
                                    ]
                                ];
                            }
                        }
                    }
                }
            }
        }


        // --------------------------------------------------
        // NORMAL MATCHING
        // --------------------------------------------------

        foreach ($pathParts as $index => $part) {

            $this->routerLog(
                '--------------------------------'
            );

            $this->routerLog(
                "Processing segment [$index]",
                $part
            );


            $this->routerLog(
                'Current node keys',
                array_keys($node)
            );


            // ----------------------------------------------
            // 1. STATIC
            // ----------------------------------------------

            if (isset($node[$part])) {

                $this->routerLog(
                    'STATIC MATCH',
                    $part
                );

                $node = &$node[$part];

                continue;
            }


            $this->routerLog(
                'No static match',
                $part
            );


            // ----------------------------------------------
            // 2. GREEDY slugPath
            // ----------------------------------------------

            if (isset($node['{param}'])) {

                foreach (
                    $node['{param}']
                    as $paramName => $paramData
                ) {

                    $matchType =
                        $paramData['matchType'] ?? null;


                    $this->routerLog(
                        'Checking parameter',
                        [
                            'name' => $paramName,
                            'type' => $matchType,
                            'value' => $part
                        ]
                    );


                    if ($matchType === 'slugPath') {

                        $value = implode(
                            '/',
                            array_slice(
                                $pathParts,
                                $index
                            )
                        );


                        $params[$paramName] = $value;


                        $this->routerLog(
                            'GREEDY MATCH',
                            [
                                'param' => $paramName,
                                'value' => $value
                            ]
                        );


                        $node =
                            &$node['{param}'][$paramName];

                        break 2;
                    }
                }
            }


            // ----------------------------------------------
            // 3. REGULAR PARAMETER
            // ----------------------------------------------

            if (isset($node['{param}'])) {

                $matched = false;


                foreach (
                    $node['{param}']
                    as $paramName => $paramData
                ) {

                    $matchType =
                        $paramData['matchType'] ?? null;


                    $this->routerLog(
                        'Trying parameter match',
                        [
                            'name' => $paramName,
                            'type' => $matchType,
                            'value' => $part
                        ]
                    );


                    $paramValue =
                        $this->matchParamType(
                            $part,
                            $matchType
                        );


                    if ($paramValue !== null) {

                        $params[$paramName] =
                            $paramValue;


                        $this->routerLog(
                            'PARAMETER MATCH',
                            [
                                'name' => $paramName,
                                'value' => $paramValue
                            ]
                        );


                        $node =
                            &$node['{param}'][$paramName];

                        $matched = true;

                        break;
                    }


                    $this->routerLog(
                        'Parameter rejected',
                        [
                            'name' => $paramName,
                            'value' => $part
                        ]
                    );
                }


                if ($matched) {
                    continue;
                }
            }


            // ----------------------------------------------
            // 4. WILDCARD
            // ----------------------------------------------

            if (isset($node['*'])) {

                $this->routerLog(
                    'WILDCARD MATCH',
                    $part
                );

                $node = &$node['*'];

                continue;
            }


            // ----------------------------------------------
            // 5. LOCAL slugPath FALLBACK
            // ----------------------------------------------

            $this->routerLog(
                'No normal match - checking local slugPath'
            );


            if (isset($node['{param}'])) {

                foreach (
                    $node['{param}']
                    as $paramName => $paramData
                ) {

                    if (
                        ($paramData['matchType'] ?? null)
                        === 'slugPath'
                    ) {

                        $value = implode(
                            '/',
                            array_slice(
                                $pathParts,
                                $index
                            )
                        );


                        $params[$paramName] = $value;

                        $node =
                            &$node['{param}'][$paramName];


                        $this->routerLog(
                            'LOCAL slugPath FALLBACK',
                            [
                                'param' => $paramName,
                                'value' => $value
                            ]
                        );


                        if (isset($node['@'])) {

                            $this->routerLog(
                                'LOCAL slugPath ROUTE MATCHED',
                                $node['@']
                            );

                            return [
                                'target' => $node['@'],
                                'params' => $params
                            ];
                        }
                    }
                }
            }


            // ----------------------------------------------
            // NO MATCH
            // ----------------------------------------------

            $this->routerLog(
                'NO MATCH for segment',
                [
                    'index' => $index,
                    'part'  => $part,
                    'url'   => $requestUrl,
                    'params'=> $params
                ]
            );


            $this->routerLog('========== MATCH END ==========');

            return false;
        }


        // --------------------------------------------------
        // FINAL ROUTE
        // --------------------------------------------------

        if (isset($node['@'])) {

            $matchedRoute = $node['@'];


            $this->routerLog(
                'FINAL ROUTE MATCHED',
                [
                    'target' => $matchedRoute,
                    'params' => $params
                ]
            );


            $this->saveRouteUsageData(
                $matchedRoute
            );


            return [
                'target' => $matchedRoute,
                'params' => $params
            ];
        }


        // --------------------------------------------------
        // GLOBAL slugPath
        // --------------------------------------------------

        $this->routerLog(
            'No final target - checking global slugPath'
        );


        if (isset($this->routes[$requestMethod]['{param}'])) {

            foreach (
                $this->routes[$requestMethod]['{param}']
                as $paramName => $paramData
            ) {

                if (
                    ($paramData['matchType'] ?? null)
                    === 'slugPath'
                ) {

                    $matchedRoute =
                        $paramData['@'] ?? null;


                    if ($matchedRoute) {

                        $params[$paramName] =
                            ltrim($requestUrl, '/');


                        $this->routerLog(
                            'GLOBAL slugPath MATCHED',
                            [
                                'target' => $matchedRoute,
                                'param'  => $paramName,
                                'value'  => $params[$paramName]
                            ]
                        );


                        $this->saveRouteUsageData(
                            $matchedRoute
                        );


                        return [
                            'target' => $matchedRoute,
                            'params' => $params
                        ];
                    }
                }
            }
        }


        $this->routerLog(
            'NO ROUTE MATCHED',
            [
                'method' => $requestMethod,
                'url'    => $requestUrl,
                'params' => $params
            ]
        );

        $this->routerLog('========== MATCH END ==========');

        return false;
    }

    public function matchONW($requestUrl = null, $requestMethod = null)
    {
        if ($requestUrl === null) {
            $requestUrl = $_SERVER['REQUEST_URI'] ?? '/';
        }

        // Strip base path
        // $requestUrl = substr($requestUrl, strlen($this->basePath));

        // Remove query string
        if (($strpos = strpos($requestUrl, '?')) !== false) {
            $requestUrl = substr($requestUrl, 0, $strpos);
        }

        if ($requestMethod === null) {
            $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        }

        $projectField = $_SERVER['PRJCTFLD'] ?? ($_ENV['PRJCTFLD'] ?? '');
        $requestUrl = str_replace($projectField, '', $requestUrl);

        // Normalize path
        $requestUrl = '/' . trim($requestUrl, '/');
        $pathParts  = explode('/', trim($requestUrl, '/'));

        $node   = &$this->routes[$requestMethod];
        $params = [];

        // 🩵 Special case: if URL matches the base of a greedy route like /bo
        if (!empty($pathParts)) {
            $first = $pathParts[0];
            if (isset($this->routes[$requestMethod][$first]['{param}'])) {
                foreach ($this->routes[$requestMethod][$first]['{param}'] as $paramName => $paramData) {
                    if ($paramData['matchType'] === 'slugPath') {
                        // if URL is exactly /bo (no more segments)
                        if (count($pathParts) === 1) {
                            $matchedRoute = $this->routes[$requestMethod][$first]['{param}'][$paramName]['@'] ?? null;
                            if ($matchedRoute) {
                                $this->saveRouteUsageData($matchedRoute);
                                return [
                                    'target' => $matchedRoute,
                                    'params' => [$paramName => '']
                                ];
                            }
                        }
                    }
                }
            }
        }

        // 🧭 Continue normal matching
        foreach ($pathParts as $index => $part) {
            // 1. Exact static match
            if (isset($node[$part])) {
                $node = &$node[$part];
                continue;
            }

            // 2. Check for greedy slugPath parameter (catch-all)
            if (isset($node['{param}'])) {
                foreach ($node['{param}'] as $paramName => $paramData) {
                    if ($paramData['matchType'] === 'slugPath') {
                        // Capture everything after this point
                        $params[$paramName] = implode('/', array_slice($pathParts, $index));
                        $node = &$node['{param}'][$paramName];
                        break 2; // stop matching
                    }
                }
            }

            // 3. Regular parameter match
            if (isset($node['{param}'])) {
                $matched = false;
                foreach ($node['{param}'] as $paramName => $paramData) {
                    $matchType  = $paramData['matchType'];
                    $paramValue = $this->matchParamType($part, $matchType);
                    if ($paramValue !== null) {
                        $params[$paramName] = $paramValue;
                        $node = &$node['{param}'][$paramName];
                        $matched = true;
                        break;
                    }
                }
                if ($matched) {
                    continue;
                }
            }

            // 4. Wildcard
            if (isset($node['*'])) {
                $node = &$node['*'];
                continue;
            }

            // 5. No match found
            // 5. No match found — check for local slugPath fallback
        if (isset($node['{param}'])) {
            foreach ($node['{param}'] as $paramName => $paramData) {
                if ($paramData['matchType'] === 'slugPath') {
                    $params[$paramName] = implode('/', array_slice($pathParts, $index));
                    $node = &$node['{param}'][$paramName];
                    if (isset($node['@'])) {
                        return [
                            'target' => $node['@'],
                            'params' => $params
                        ];
                    }
                }
            }
        }

            return false;
        }

        // 6. Final route check
        if (isset($node['@'])) {
            $matchedRoute = $node['@'];
            $this->saveRouteUsageData($matchedRoute);
            return [
                'target' => $matchedRoute,
                'params' => $params
            ];
        }

        // 🧩 Fallback: global slugPath route (if defined)
        if (isset($this->routes[$requestMethod]['{param}'])) {
            foreach ($this->routes[$requestMethod]['{param}'] as $paramName => $paramData) {
                if ($paramData['matchType'] === 'slugPath') {
                    $matchedRoute = $paramData['@'] ?? null;
                    if ($matchedRoute) {
                        $params[$paramName] = ltrim($requestUrl, '/');
                        $this->saveRouteUsageData($matchedRoute);
                        return [
                            'target' => $matchedRoute,
                            'params' => $params
                        ];
                    }
                }
            }
        }

        return false;
    }


    public function matchXW($requestUrl = null, $requestMethod = null)
    {
        if ($requestUrl === null) {
            $requestUrl = $_SERVER['REQUEST_URI'] ?? '/';
        }

        // Strip base path
        $requestUrl = substr($requestUrl, strlen($this->basePath));

        // Remove query string
        if (($strpos = strpos($requestUrl, '?')) !== false) {
            $requestUrl = substr($requestUrl, 0, $strpos);
        }

        if ($requestMethod === null) {
            $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        }

        $projectField = $_SERVER['PRJCTFLD'] ?? ($_ENV['PRJCTFLD'] ?? '');
        $requestUrl = str_replace($projectField, '', $requestUrl);

        // Normalize path
        $requestUrl = '/' . trim($requestUrl, '/');
        $pathParts  = explode('/', trim($requestUrl, '/'));

        $node   = &$this->routes[$requestMethod];
        $params = [];

        // 🩵 Special case: if URL matches the base of a greedy route like /bo
        if (!empty($pathParts)) {
            $first = $pathParts[0];
            if (isset($this->routes[$requestMethod][$first]['{param}'])) {
                foreach ($this->routes[$requestMethod][$first]['{param}'] as $paramName => $paramData) {
                    if ($paramData['matchType'] === 'slugPath') {
                        // if URL is exactly /bo (no more segments)
                        if (count($pathParts) === 1) {
                            $matchedRoute = $this->routes[$requestMethod][$first]['{param}'][$paramName]['@'] ?? null;
                            if ($matchedRoute) {
                                $this->saveRouteUsageData($matchedRoute);
                                return [
                                    'target' => $matchedRoute,
                                    'params' => [$paramName => '']
                                ];
                            }
                        }
                    }
                }
            }
        }

        // 🧭 Continue normal matching
        foreach ($pathParts as $index => $part) {
            // 1. Exact static match
            if (isset($node[$part])) {
                $node = &$node[$part];
                continue;
            }

            // 2. Check for greedy slugPath parameter (catch-all)
            if (isset($node['{param}'])) {
                foreach ($node['{param}'] as $paramName => $paramData) {
                    if ($paramData['matchType'] === 'slugPath') {
                        // Capture everything after this point
                        $params[$paramName] = implode('/', array_slice($pathParts, $index));
                        $node = &$node['{param}'][$paramName];
                        break 2; // stop matching
                    }
                }
            }

            // 3. Regular parameter match
            if (isset($node['{param}'])) {
                $matched = false;
                foreach ($node['{param}'] as $paramName => $paramData) {
                    $matchType  = $paramData['matchType'];
                    $paramValue = $this->matchParamType($part, $matchType);
                    if ($paramValue !== null) {
                        $params[$paramName] = $paramValue;
                        $node = &$node['{param}'][$paramName];
                        $matched = true;
                        break;
                    }
                }
                if ($matched) {
                    continue;
                }
            }

            // 4. Wildcard
            if (isset($node['*'])) {
                $node = &$node['*'];
                continue;
            }

            // 5. No match found
            // 5. No match found — check for local slugPath fallback
        if (isset($node['{param}'])) {
            foreach ($node['{param}'] as $paramName => $paramData) {
                if ($paramData['matchType'] === 'slugPath') {
                    $params[$paramName] = implode('/', array_slice($pathParts, $index));
                    $node = &$node['{param}'][$paramName];
                    if (isset($node['@'])) {
                        return [
                            'target' => $node['@'],
                            'params' => $params
                        ];
                    }
                }
            }
        }

            return false;
        }

        // 6. Final route check
        if (isset($node['@'])) {
            $matchedRoute = $node['@'];
            $this->saveRouteUsageData($matchedRoute);
            return [
                'target' => $matchedRoute,
                'params' => $params
            ];
        }

        // 🧩 Fallback: global slugPath route (if defined)
        if (isset($this->routes[$requestMethod]['{param}'])) {
            foreach ($this->routes[$requestMethod]['{param}'] as $paramName => $paramData) {
                if ($paramData['matchType'] === 'slugPath') {
                    $matchedRoute = $paramData['@'] ?? null;
                    if ($matchedRoute) {
                        $params[$paramName] = ltrim($requestUrl, '/');
                        $this->saveRouteUsageData($matchedRoute);
                        return [
                            'target' => $matchedRoute,
                            'params' => $params
                        ];
                    }
                }
            }
        }

        return false;
    }


    public function matchX($requestUrl = null, $requestMethod = null)
    {
        if ($requestUrl === null) {
            $requestUrl = $_SERVER['REQUEST_URI'] ?? '/';
        }

        // Strip base path
        $requestUrl = substr($requestUrl, strlen($this->basePath));

        // Remove query string
        if (($strpos = strpos($requestUrl, '?')) !== false) {
            $requestUrl = substr($requestUrl, 0, $strpos);
        }

        if ($requestMethod === null) {
            $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        }

        $projectField = $_SERVER['PRJCTFLD'] ?? ($_ENV['PRJCTFLD'] ?? '');
        $requestUrl = str_replace($projectField, '', $requestUrl);

        $pathParts = explode('/', trim($requestUrl, '/'));
        $node   = &$this->routes[$requestMethod];
        $params = [];

        foreach ($pathParts as $index => $part) {
            // 1. Exact static match
            if (isset($node[$part])) {
                $node = &$node[$part];
                continue;
            }

            // 2. Check for greedy slugPath parameter (catch-all)
            if (isset($node['{param}'])) {
                foreach ($node['{param}'] as $paramName => $paramData) {
                    if ($paramData['matchType'] === 'slugPath') {
                        // Capture the rest of the URL and stop matching further
                        $params[$paramName] = implode('/', array_slice($pathParts, $index));
                        $node = &$node['{param}'][$paramName];
                        break 2; // Stop further matching
                    }
                }
            }

            // 3. Regular parameter match
            if (isset($node['{param}'])) {
                $matched = false;
                foreach ($node['{param}'] as $paramName => $paramData) {
                    $matchType  = $paramData['matchType'];
                    $paramValue = $this->matchParamType($part, $matchType);
                    if ($paramValue !== null) {
                        $params[$paramName] = $paramValue;
                        $node = &$node['{param}'][$paramName];
                        $matched = true;
                        break;
                    }
                }
                if ($matched) {
                    continue;
                }
            }

            // 4. Wildcard match
            if (isset($node['*'])) {
                $node = &$node['*'];
                continue;
            }

            // 5. No match at this level
            return false;
        }

        // 6. Check for direct route match
        if (isset($node['@'])) {
            $matchedRoute = $node['@'];
            $this->saveRouteUsageData($matchedRoute);

            return [
                'target' => $matchedRoute,
                'params' => $params
            ];
        }

        return false;
    }


    public function matchOW($requestUrl = null, $requestMethod = null) {
        if ($requestUrl === null) {
            $requestUrl = $_SERVER['REQUEST_URI'] ?? '/';
        }

        // Strip base path
        $requestUrl = substr($requestUrl, strlen($this->basePath));

        // Remove query string
        if (($strpos = strpos($requestUrl, '?')) !== false) {
            $requestUrl = substr($requestUrl, 0, $strpos);
        }

        if ($requestMethod === null) {
            $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        }

        $projectField = $_SERVER['PRJCTFLD'] ?? ($_ENV['PRJCTFLD'] ?? '');
        $requestUrl = str_replace($projectField, '', $requestUrl);

        $pathParts = explode('/', trim($requestUrl, '/'));

        $node   = &$this->routes[$requestMethod];
        $params = [];

        foreach ($pathParts as $part) {
            // 1. Check for exact static match
            if (isset($node[$part])) {
                $node = &$node[$part];
                continue;
            }

            // 2. Check for param match
            if (isset($node['{param}'])) {
                $matched = false;
                foreach ($node['{param}'] as $paramName => $paramData) {
                    $matchType  = $paramData['matchType'];
                    $paramValue = $this->matchParamType($part, $matchType);
                    if ($paramValue !== null) {
                        $params[$paramName] = $paramValue;
                        $node = &$node['{param}'][$paramName];
                        $matched = true;
                        break;
                    }
                }
                if ($matched) {
                    continue;
                }
            }

            // 3. Check for wildcard
            if (isset($node['*'])) {
                $node = &$node['*'];
                continue;
            }

            // No match at this level
            return false;
        }

        if (isset($node['@'])) {
            $matchedRoute = $node['@'];

            // Optional: log usage
            $this->saveRouteUsageData($matchedRoute);

            return [
                'target' => $matchedRoute,
                'params' => $params
            ];
        }

        return false;
    }


    public function matchO($requestUrl = null, $requestMethod = null) {
        if($requestUrl === null) {
			$requestUrl = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
		}//
		// strip base path from request url
		$requestUrl = substr($requestUrl, strlen($this->basePath));
		
		// Strip query string (?a=b) from Request Url
		if (($strpos = strpos($requestUrl, '?')) !== false) {
			$requestUrl = substr($requestUrl, 0, $strpos);
		}

        if($requestMethod === null) {
			$requestMethod = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
		}

        $projectField = $_SERVER['PRJCTFLD'] ?? ($_ENV['PRJCTFLD'] ?? '');
        // die($requestUrl);
        $requestUrl = str_replace($projectField, '', $requestUrl);

        $pathParts = explode('/', trim($requestUrl, '/'));

        $node = &$this->routes[$requestMethod];  
        $params = [];
        // die(print_r($pathParts));
        foreach ($pathParts as $part) {
            if (isset($node[$part])) {
                $node = &$node[$part];
            } elseif (isset($node['{param}'])) {
                // Extract parameter value
                
                $paramName = key($node['{param}']);
                if($paramName){
                    $matchType = $node['{param}'][$paramName]['matchType'];
                    $paramValue = $this->matchParamType($part, $matchType);
                    // die($paramValue);
                    if ($paramValue !== null) {
                        $params[$paramName] = $paramValue;
                        $node = &$node['{param}'][$paramName];
                    } else {
                        return false; // Parameter value does not match type
                    }
                }
            } elseif (isset($node['*'])) {
                $node = &$node['*'];
            } else {
                return false;
            }
        }

        if (isset($node['@'])) {
            $matchedRoute = $node['@'];
        
            // Log the route usage
            $this->saveRouteUsageData($matchedRoute);
            //

            return ['target' => $node['@'], 'params' => $params];
        } else {
            return false;
        }
    }

    private function matchParamType($value, $matchType) {
        if (isset($this->matchTypes[$matchType])) {
            $regex = $this->matchTypes[$matchType];
            // Escape special characters in the regex pattern using a different delimiter
            // $regex = preg_quote($regex, '#');
            return preg_match('/^' . $regex . '$/uD', $value) ? $value : null;
        } else {
            // If the match type is not found, return the value as is
            return $value;
        }
    }

    public function group($prefix, $routes){
		// print_r( $routes);
		$groutes = [];
        foreach($routes as $k=>$r){
			// print_r($k);
            $routes[$k][1] = $prefix.$r[1];
			// print_r($routes[$k]); 
			// echo '<br>';	
		}
		// print_r($routes);
		// die();
        $this->addRoutes($routes);
	}

    private function saveRoutingTreeToFile($treeFile) {
        // Clone routes so we can safely modify before serialization
        $routesToSerialize = $this->routes;

        // Recursively remove closures from routes to avoid serialization error
        $this->removeClosures($routesToSerialize);

        $serializedTree = serialize($routesToSerialize);

        file_put_contents($treeFile, $serializedTree, LOCK_EX);
    }

    private function removeClosures(&$node) {
        if (is_array($node)) {
            foreach ($node as $key => &$value) {
                if ($key === '@' && $value instanceof \Closure) {
                    // Replace closure with a placeholder or null
                    $value = null; // or 'closure_not_serializable'
                } elseif (is_array($value)) {
                    $this->removeClosures($value);
                }
            }
        }
    }

    private function saveRoutingTreeToFileO($treeFile) {
        // Serialize the routing tree
        $serializedTree = serialize($this->routes);

         // Write serialized tree to file
         file_put_contents($treeFile, $serializedTree, LOCK_EX);

    }

    public function getMatch(){
        $controllerClass = '';
        // Match requests
        $match = $this->match();
        if ($match !== false) {
            // echo "Matched route: ".print_r($match);

            if(is_string($match['target'])){

                $exploded = explode('@', $match['target']); //Split the target
            
                if (count($exploded) >= 2) {
                    list($controllerClass, $action) = $exploded;


                    //Attempt calls
                    if ( is_callable([$controllerClass, $action]) ) { //die('callable '.$controllerClass .' action: '.$action);
                        $obj = new $controllerClass();
                        echo call_user_func_array([$obj, $action], $match['params']);
                    } else { //die('not callable');
                        // here your routes are wrong.
                        // Throw an exception in debug, send a 500 error in production
                        // echo 'Exception';

                        // die(print_r($match['target']));
                        //fallback to old routes
                        // if(is_callable( $match['target'])){
                            // echo call_user_func_array( $match['target'], $match['params'] );
                        // }

                        list($className, $methodName) = explode('@', $match['target']);
                        // dieVal(method_exists($className, $methodName));
                        $class = new $className;
                        // dieVal($match['target']);
                        // dieVal(new \BoraSlim\Core\Modules\App\Controllers\HomeController);
                        if (class_exists($className) && method_exists($class, $methodName)) {
                            echo call_user_func_array([$class, $methodName], $match['params']);
                        } else {
                            die("Invalid callback: $match[target]");
                        }
                    }
                }else { //Revert to normalroutes
                    //fallback to old routes
                    $exploded = explode('@', $match['target']); //Split the target

                    if (count($exploded) >= 2) {
                        list($controller, $action) = $exploded;
            
                        //Attempt calls
                        if ( is_callable([$controllerClass, $action]) ) { //die('callable '.$controllerClass .' action: '.$action);
                            $obj = new $controllerClass();
                            echo call_user_func_array([$obj, $action], $match['params']);
                        } else { //die('not callable');
                            // here your routes are wrong.
                            // Throw an exception in debug, send a 500 error in production
                            // echo 'Exception';
                            //fallback to old routes
                            call_user_func_array( $match['target'], $match['params'] );
                        }
                    }else{
                        call_user_func_array( $match['target'], $match['params'] );
                    }

                }
                
            
            }else{ //Target not string
                call_user_func_array( $match['target'], $match['params'] );
            }

        }  else {
            echo "No route matched.";
        }
    }

    //Enhancements
    // New method for analyzing route usage
    public function analyzeRouteUsage() {
        if (file_exists($this->usageFile)) {
            $this->routeUsage = unserialize(file_get_contents($this->usageFile));
        } else {
            echo "No route usage data found.";
            return;
        }

        arsort($this->routeUsage);
        $topRoutes = array_slice($this->routeUsage, 0, $this->cacheThreshold, true);

        // Cache top routes
        $this->cachedRoutes = $topRoutes;

        echo "Top 5 Most-Used Routes Cached:\n";
        foreach ($topRoutes as $route => $count) {
            echo "Route: $route, Usage: $count\n<br>";
        }
    }

    

    private function saveRouteUsageData($route) {

        // Closures are runtime targets and cannot be used
        // as array keys or persisted as route usage identifiers.
        if ($route instanceof \Closure) {
            return;
        }

        if (!is_string($route)) {
            return;
        }
        
        // Load existing route usage data from file
        $this->routeUsage = file_exists($this->usageFile) ? unserialize(file_get_contents($this->usageFile)) : [];
    
        // Initialize the route usage count if it doesn’t exist, then increment
        if (!isset($this->routeUsage[$route])) {
            $this->routeUsage[$route] = 0;
        }
        $this->routeUsage[$route]++;
    
        // Save the updated route usage data back to the file
        file_put_contents($this->usageFile, serialize($this->routeUsage), LOCK_EX);
    }

    // Optional: Method to clear route usage counts
    public function clearRouteUsage() {
        $this->routeUsage = [];
    }
       
}