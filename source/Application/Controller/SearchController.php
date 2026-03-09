<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

namespace OxidEsales\EshopCommunity\Application\Controller;

use OxidEsales\Eshop\Application\Model\ArticleList;
use OxidEsales\Eshop\Core\Registry;
use OxidEsales\EshopCommunity\Core\Di\ContainerFacade;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Event\AfterProductSearchEvent;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Event\BeforeProductSearchEvent;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\ProductSearchCriteria;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\ProductSearchServiceInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Search\EqualsFilter;
use OxidEsales\EshopCommunity\Internal\Framework\Search\Pagination;
use OxidEsales\EshopCommunity\Internal\Framework\Search\SearchTerm;
use OxidEsales\EshopCommunity\Internal\Framework\Search\SortDirection;
use OxidEsales\EshopCommunity\Internal\Framework\Search\Sorting;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Articles searching class.
 * Performs searching through articles in database.
 */
class SearchController extends \OxidEsales\Eshop\Application\Controller\FrontendController
{
    /**
     * Count of all found articles.
     *
     * @var integer
     */
    protected $_iAllArtCnt = 0;

    /**
     * Number of possible pages.
     *
     * @var integer
     */
    protected $_iCntPages = null;

    /**
     * Current class template name.
     *
     * @var string
     */
    protected $_sThisTemplate = 'page/search/search';

    /**
     * List type
     *
     * @var string
     */
    protected $_sListType = 'search';

    /**
     * Marked which defines if current view is sortable or not
     *
     * @var bool
     */
    protected $_blShowSorting = true;

    /**
     * If search was empty
     *
     * @var bool
     */
    protected $_blEmptySearch = null;

    /**
     * Similar recommendation lists
     *
     * @deprecated since v5.3 (2016-06-17); Listmania will be moved to an own module.
     *
     * @var object
     */
    protected $_oRecommList = null;

    /**
     * Search parameter for Html
     *
     * @var string
     */
    protected $_sSearchParamForHtml = null;

    /**
     * Search parameter
     *
     * @var string
     */
    protected $_sSearchParam = null;

    /**
     * Searched category
     *
     * @var string
     */
    protected $_sSearchCatId = null;

    /**
     * Searched vendor
     *
     * @var string
     */
    protected $_sSearchVendor = null;

    /**
     * Searched manufacturer
     *
     * @var string
     */
    protected $_sSearchManufacturer = null;

    /**
     * If called class is search
     *
     * @var bool
     */
    protected $_blSearchClass = null;

    /**
     * Page navigation
     *
     * @var object
     */
    protected $_oPageNavigation = null;

    /**
     * Current view search engine indexing state
     *
     * @var int
     */
    protected $_iViewIndexState = VIEW_INDEXSTATE_NOINDEXNOFOLLOW;

    /**
     * Array of id to form recommendation list.
     *
     * @deprecated since v5.3 (2016-06-17); Listmania will be moved to an own module.
     *
     * @var array
     */
    protected $_aSimilarRecommListIds = null;

    /**
     * Fetches search parameter from GET/POST/session, prepares search
     * SQL (search::GetWhere()), and executes it forming the list of
     * found articles. Article list is stored at search::_aArticleList
     * array.
     *
     * @return null
     */
    public function init()
    {
        parent::init();

        $searchParameter = Registry::getRequest()->getRequestParameter('searchparam');
        $searchParamForQuery = !empty($searchParameter) ? trim($searchParameter) : null;

        $searchCategory = Registry::getRequest()->getRequestEscapedParameter('searchcnid');
        $initialSearchCat = $searchCategory ? rawurldecode($searchCategory) : null;
        $this->_sSearchCatId = $initialSearchCat;

        $searchVendor = Registry::getRequest()->getRequestEscapedParameter('searchvendor');
        $initialSearchVendor = $searchVendor ? rawurldecode($searchVendor) : null;

        $searchManufacturer = Registry::getRequest()->getRequestEscapedParameter('searchmanufacturer');
        $initialSearchManufacturer = $searchManufacturer ? rawurldecode($searchManufacturer) : null;
        $this->_sSearchManufacturer = $initialSearchManufacturer;

        $this->_aArticleList = null;
        $this->_blEmptySearch = false;
        if (!$searchParamForQuery && !$initialSearchCat && !$initialSearchVendor && !$initialSearchManufacturer) {
            $this->_blEmptySearch = true;

            return false;
        }

        if (!Registry::getConfig()->getConfigParam('bl_perfLoadManufacturerTree')) {
            $initialSearchManufacturer = null;
        }

        $itemsPerPage = max(1, (int) Registry::getConfig()->getConfigParam('iNrofCatArticles'));

        if (ContainerFacade::getParameter('oxid_esales.product_search_enabled')) {
            if (!ContainerFacade::has(ProductSearchServiceInterface::class)) {
                ContainerFacade::get(LoggerInterface::class)->warning(
                    'Product search service is not registered, falling back to legacy search.'
                );
            } else {
                try {
                    $filters = [];
                    if ($initialSearchCat) {
                        $filters[] = new EqualsFilter('oxcatnid', $initialSearchCat);
                    }
                    if ($initialSearchVendor) {
                        $filters[] = new EqualsFilter('oxvendorid', $initialSearchVendor);
                    }
                    if ($initialSearchManufacturer) {
                        $filters[] = new EqualsFilter('oxmanufacturerid', $initialSearchManufacturer);
                    }

                    $sorting = [];
                    $sortingData = $this->getSorting($this->getSortIdent());
                    $sortDirection = SortDirection::tryFrom(strtoupper((string) ($sortingData['sortdir'] ?? '')));
                    if (is_array($sortingData) && !empty($sortingData['sortby']) && $sortDirection !== null) {
                        $sorting[] = new Sorting($sortingData['sortby'], $sortDirection);
                    }

                    $criteria = new ProductSearchCriteria(
                        Pagination::fromPage(
                            max(1, (int) Registry::getRequest()->getRequestParameter('pgNr') + 1),
                            $itemsPerPage
                        ),
                        new SearchTerm($searchParamForQuery ?? ''),
                        $filters,
                        $sorting
                    );

                    $beforeEvent = ContainerFacade::dispatch(new BeforeProductSearchEvent($criteria));
                    $result = ContainerFacade::get(ProductSearchServiceInterface::class)
                        ->search($beforeEvent->getSearchCriteria(), $beforeEvent->getContext());
                    $afterEvent = ContainerFacade::dispatch(new AfterProductSearchEvent($result));

                    $articleList = oxNew(ArticleList::class);
                    $articleList->loadIds(array_map('strval', $afterEvent->getSearchResult()->getProductIds()));
                    $this->_aArticleList = $articleList;
                    $this->_iAllArtCnt = $afterEvent->getSearchResult()->getTotal();
                } catch (Throwable $e) {
                    ContainerFacade::get(LoggerInterface::class)->error(
                        'Unable to use search service falling back to legacy search.',
                        ['exception' => $e]
                    );
                }
            }
        }

        if ($this->_aArticleList === null) {
            $searchHandler = oxNew(\OxidEsales\Eshop\Application\Model\Search::class);
            $searchList = $searchHandler->getSearchArticles(
                $searchParamForQuery,
                $initialSearchCat,
                $initialSearchVendor,
                $initialSearchManufacturer,
                $this->getSortingSql($this->getSortIdent())
            );

            $this->_aArticleList = $searchList;
            $this->_iAllArtCnt = 0;

            if ($searchList->count()) {
                $this->_iAllArtCnt = $searchHandler->getSearchArticleCount(
                    $searchParamForQuery,
                    $initialSearchCat,
                    $initialSearchVendor,
                    $initialSearchManufacturer
                );
            }
        }

        $this->_iCntPages = ceil($this->_iAllArtCnt / $itemsPerPage);
    }

    /**
     * Forms search navigation URLs, executes parent::render() and
     * returns name of template to render search::_sThisTemplate.
     *
     * @return  string  current template file name
     */
    public function render()
    {
        parent::render();
        // processing list articles
        $this->processListArticles();

        return $this->_sThisTemplate;
    }

    /**
     * Iterates through list articles and performs list view specific tasks:
     *  - sets type of link which needs to be generated (Manufacturer link)
     */
    protected function processListArticles()
    {
        $sAddDynParams = $this->getAddUrlParams();
        if ($sAddDynParams && ($aArtList = $this->getArticleList())) {
            $blSeo = \OxidEsales\Eshop\Core\Registry::getUtils()->seoIsActive();
            foreach ($aArtList as $oArticle) {
                // appending std and dynamic urls
                if (!$blSeo) {
                    // only if seo is off..
                    $oArticle->appendStdLink($sAddDynParams);
                }
                $oArticle->appendLink($sAddDynParams);
            }
        }
    }

    /**
     * Returns additional URL parameters which must be added to list products urls
     *
     * @return string
     */
    public function getAddUrlParams()
    {
        $sAddParams = parent::getAddUrlParams();
        $sAddParams .= ($sAddParams ? '&amp;' : '') . "listtype={$this->_sListType}";
        $oConfig = \OxidEsales\Eshop\Core\Registry::getConfig();

        if ($sParam = Registry::getRequest()->getRequestParameter('searchparam')) {
            $sAddParams .= "&amp;searchparam=" . rawurlencode($sParam);
        }

        if ($sParam = Registry::getRequest()->getRequestEscapedParameter('searchcnid')) {
            $sAddParams .= "&amp;searchcnid=$sParam";
        }

        if ($sParam = rawurldecode(Registry::getRequest()->getRequestEscapedParameter('searchvendor'))) {
            $sAddParams .= "&amp;searchvendor=$sParam";
        }

        if ($sParam = rawurldecode(Registry::getRequest()->getRequestEscapedParameter('searchmanufacturer'))) {
            $sAddParams .= "&amp;searchmanufacturer=$sParam";
        }

        return $sAddParams;
    }

    /**
     * Template variable getter. Returns similar recommendation lists
     *
     * @return object
     */
    protected function isSearchClass()
    {
        if ($this->_blSearchClass === null) {
            $this->_blSearchClass = false;
            if ('search' == strtolower(\OxidEsales\Eshop\Core\Registry::getConfig()->getRequestControllerId())) {
                $this->_blSearchClass = true;
            }
        }

        return $this->_blSearchClass;
    }

    /**
     * Template variable getter. Returns if searched was empty
     *
     * @return bool
     */
    public function isEmptySearch()
    {
        return $this->_blEmptySearch;
    }

    /**
     * Template variable getter. Returns searched article list
     *
     * @return array
     */
    public function getArticleList()
    {
        return $this->_aArticleList;
    }

    /**
     * Return array of id to form recommend list.
     *
     * @deprecated since v5.3 (2016-06-17); Listmania will be moved to an own module.
     *
     * @return array
     */
    public function getSimilarRecommListIds()
    {
        if ($this->_aSimilarRecommListIds === null) {
            $this->_aSimilarRecommListIds = false;

            $aList = $this->getArticleList();
            if ($aList && $aList->count() > 0) {
                $this->_aSimilarRecommListIds = $aList->arrayKeys();
            }
        }

        return $this->_aSimilarRecommListIds;
    }

    /**
     * Template variable getter. Returns search parameter for Html
     *
     * @return string
     */
    public function getSearchParamForHtml()
    {
        if ($this->_sSearchParamForHtml === null) {
            $this->_sSearchParamForHtml = false;
            if ($this->isSearchClass()) {
                $this->_sSearchParamForHtml = Registry::getRequest()->getRequestEscapedParameter('searchparam');
            }
        }

        return $this->_sSearchParamForHtml;
    }

    /**
     * Template variable getter. Returns search parameter
     *
     * @return string
     */
    public function getSearchParam()
    {
        if ($this->_sSearchParam === null) {
            $this->_sSearchParam = false;
            if ($this->isSearchClass()) {
                $this->_sSearchParam = rawurlencode(Registry::getRequest()->getRequestParameter('searchparam'));
            }
        }

        return $this->_sSearchParam;
    }

    /**
     * Template variable getter. Returns searched category id
     *
     * @return string
     */
    public function getSearchCatId()
    {
        if ($this->_sSearchCatId === null) {
            $this->_sSearchCatId = false;
            if ($this->isSearchClass()) {
                $this->_sSearchCatId = rawurldecode(Registry::getRequest()->getRequestEscapedParameter('searchcnid'));
            }
        }

        return $this->_sSearchCatId;
    }

    /**
     * Template variable getter. Returns searched vendor id
     *
     * @return string
     */
    public function getSearchVendor()
    {
        if ($this->_sSearchVendor === null) {
            $this->_sSearchVendor = false;
            if ($this->isSearchClass()) {
                // searching in vendor #671
                $this->_sSearchVendor = rawurldecode(Registry::getRequest()->getRequestEscapedParameter('searchvendor'));
            }
        }

        return $this->_sSearchVendor;
    }

    /**
     * Template variable getter. Returns searched Manufacturer id
     *
     * @return string
     */
    public function getSearchManufacturer()
    {
        if ($this->_sSearchManufacturer === null) {
            $this->_sSearchManufacturer = false;
            if ($this->isSearchClass()) {
                // searching in Manufacturer #671
                $sManufacturerParameter = Registry::getRequest()->getRequestEscapedParameter('searchmanufacturer');
                $this->_sSearchManufacturer = rawurldecode($sManufacturerParameter);
            }
        }

        return $this->_sSearchManufacturer;
    }

    /**
     * Template variable getter. Returns page navigation
     *
     * @return object
     */
    public function getPageNavigation()
    {
        if ($this->_oPageNavigation === null) {
            $this->_oPageNavigation = false;
            $this->_oPageNavigation = $this->generatePageNavigation();
        }

        return $this->_oPageNavigation;
    }


    /**
     * Template variable getter. Returns active search
     *
     * @return object
     */
    public function getActiveCategory()
    {
        return $this->getActSearch();
    }

    /**
     * Returns Bread Crumb - you are here page1/page2/page3...
     *
     * @return array
     */
    public function getBreadCrumb()
    {
        $aPaths = [];
        $aPath = [];

        $iBaseLanguage = \OxidEsales\Eshop\Core\Registry::getLang()->getBaseLanguage();
        $aPath['title'] = \OxidEsales\Eshop\Core\Registry::getLang()->translateString('SEARCH', $iBaseLanguage, false);
        $aPath['link'] = $this->getLink();
        $aPaths[] = $aPath;

        return $aPaths;
    }

    /**
     * Returns config parameters blShowListDisplayType value
     *
     * @return boolean
     */
    public function canSelectDisplayType()
    {
        return \OxidEsales\Eshop\Core\Registry::getConfig()->getConfigParam('blShowListDisplayType');
    }

    /**
     * Checks if current request parameters does not block SEO redirection process
     *
     * @return bool
     */
    protected function canRedirect()
    {
        return false;
    }

    /**
     * Article count getter
     *
     * @return int
     */
    public function getArticleCount()
    {
        return $this->_iAllArtCnt;
    }

    /**
     * Return page title
     *
     * @return string
     */
    public function getTitle()
    {
        $sTitle = '';
        $sTitle .= $this->getArticleCount();
        $iBaseLanguage = \OxidEsales\Eshop\Core\Registry::getLang()->getBaseLanguage();
        $sTitle .= ' ' . \OxidEsales\Eshop\Core\Registry::getLang()->translateString('HITS_FOR', $iBaseLanguage, false);
        $sTitle .= ' "' . $this->getSearchParamForHtml() . '"';

        return $sTitle;
    }
}
