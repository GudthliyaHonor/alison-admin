<?php
/**
 * Key framework.
 *
 * @package Key
 * @copyright 2016 keylogic.com
 * @version 0.1.0
 * @link http://www.keylogic.com
 */

namespace Key\Middleware;


use Key\Exception\AppException;
use Key\Exception\NotFoundException;
use Key\Route;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Key\Abstracts\Middleware;
use Key\Routing\Routes;
use Psr\Http\Message\UriInterface;

/**
 * Middleware RestRouter
 * @package Key\Middleware
 */
class RestRouter extends Router
{

    public function getMethod()
    {

    }

    /**
     * @param UriInterface $uri
     * @return Route
     * @throws NotFoundException
     */
    protected function lookupRoute(UriInterface $uri)
    {
        /** @var \Key\Http\Request $request */
        $request = $this->container['request'];

        $routesObj = new Routes($this->container, $request, $this->container['config']['global.apiPrefix']);
        $route = $routesObj->lookup();
        if ($route && $route->isEnvMatch()) {
            if ($route->isDisabled()) {
                throw new AppException('Route is diabled');
            }
            return $route;
        }
        else {
            $this->container['logger']->error('Route not found or env not matched');
        }

        // $this->response = $this->response->withHeader('Content-Type', $outputContentType);
        $this->container['logger']->error(sprintf('Route Not Found: %s %s', $request->getMethod(), $request->getUri()));
        $this->container['logger']->error(sprintf('Request uri: %s', $uri));
        // $this->container['logger']->error(sprintf('Request path: %s', $originalPath));
        $this->container['logger']->error(sprintf('Request ip: %s', $this->getRequestIp()));
        throw new NotFoundException($this->request, $this->response);
    }

    protected function paramMatch($str)
    {
        return preg_replace_callback('/\(\:([0-9a-zA-Z_]+)\)/', function ($matches) {
            return '(?<' . $matches[1] . '>[^\/]+)';
        }, $str);
    }

    protected static function startsWith($haystack, $needle)
    {
        return substr_compare ( $haystack , $needle , 0 , strlen ( $needle ) ) === 0 ;
    }

    protected function getRequestIp()
    {
        if(getenv('HTTP_CLIENT_IP')){
            $onlineip = getenv('HTTP_CLIENT_IP');
        } elseif(getenv('HTTP_X_FORWARDED_FOR')){
            $onlineip = getenv('HTTP_X_FORWARDED_FOR');
        } elseif(getenv('REMOTE_ADDR')){
            $onlineip = getenv('REMOTE_ADDR');
        } else{
            $onlineip = null;
        }
        return $onlineip;
    }
}