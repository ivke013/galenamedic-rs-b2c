/**
 * Unit tests for filter URL utilities (CategoryFilterUrlUtils).
 * Run: npm test (from theme dir) or npx vitest run (from project root)
 */
import { createRequire } from 'module';
const require = createRequire(import.meta.url);

// Load IIFE script (attaches to global)
require('../assets/assets/js/filter-url-utils.js');

const {
  buildCleanFilterParams,
  cleanSortParams,
  cleanViewParams,
  isDefaultValue,
  DEFAULTS,
} = global.CategoryFilterUrlUtils;

function createFormData(obj) {
  const fd = new FormData();
  Object.entries(obj).forEach(([k, v]) => {
    if (Array.isArray(v)) {
      v.forEach((vv) => fd.append(k, vv));
    } else {
      fd.append(k, v);
    }
  });
  return fd;
}

describe('CategoryFilterUrlUtils', () => {
  describe('isDefaultValue', () => {
    it('returns true for empty string', () => {
      expect(isDefaultValue('sort', '')).toBe(true);
    });
    it('returns true for null/undefined', () => {
      expect(isDefaultValue('sort', null)).toBe(true);
      expect(isDefaultValue('view', undefined)).toBe(true);
    });
    it('returns true when value equals default', () => {
      expect(isDefaultValue('sort', 'newest')).toBe(true);
      expect(isDefaultValue('dir', 'asc')).toBe(true);
      expect(isDefaultValue('view', 'grid')).toBe(true);
    });
    it('returns false when value differs from default', () => {
      expect(isDefaultValue('sort', 'price')).toBe(false);
      expect(isDefaultValue('view', 'list')).toBe(false);
    });
  });

  describe('buildCleanFilterParams', () => {
    it('excludes empty values', () => {
      const fd = createFormData({ a: '', b: 'valid', c: '  ' });
      const params = buildCleanFilterParams(fd, {});
      expect(params.get('a')).toBeNull();
      expect(params.get('b')).toBe('valid');
      expect(params.get('c')).toBeNull();
    });

    it('excludes price_min when at or below range min', () => {
      const fd = createFormData({ price_min: '0', price_max: '500', 'category_ids[]': ['1'] });
      const params = buildCleanFilterParams(fd, { priceMin: 0, priceMax: 500 });
      expect(params.has('price_min')).toBe(false);
      expect(params.get('category_ids[]')).toBe('1');
    });

    it('excludes price_max when at or above range max', () => {
      const fd = createFormData({ price_min: '100', price_max: '500' });
      const params = buildCleanFilterParams(fd, { priceMin: 0, priceMax: 500 });
      expect(params.has('price_max')).toBe(false);
    });

    it('includes price_min when above range min', () => {
      const fd = createFormData({ price_min: '100', price_max: '400' });
      const params = buildCleanFilterParams(fd, { priceMin: 0, priceMax: 500 });
      expect(params.get('price_min')).toBe('100');
      expect(params.get('price_max')).toBe('400');
    });

    it('excludes sort when newest', () => {
      const fd = createFormData({ sort: 'newest', category_ids: ['1'] });
      const params = buildCleanFilterParams(fd, {});
      expect(params.has('sort')).toBe(false);
    });

    it('excludes view when grid', () => {
      const fd = createFormData({ view: 'grid', min_rating: '4' });
      const params = buildCleanFilterParams(fd, {});
      expect(params.has('view')).toBe(false);
      expect(params.get('min_rating')).toBe('4');
    });

    it('includes non-default filter values', () => {
      const fd = createFormData({
        'category_ids[]': ['1', '2'],
        'filter_brand[]': ['5'],
        min_rating: '4',
      });
      const params = buildCleanFilterParams(fd, {});
      expect(params.getAll('category_ids[]')).toEqual(['1', '2']);
      expect(params.getAll('filter_brand[]')).toEqual(['5']);
      expect(params.get('min_rating')).toBe('4');
    });

    it('excludes page param when applying filters', () => {
      const fd = createFormData({ category_ids: '1', page: '3' });
      const params = buildCleanFilterParams(fd, {});
      expect(params.has('page')).toBe(false);
      expect(params.get('category_ids')).toBe('1');
    });
  });

  describe('cleanSortParams', () => {
    it('excludes sort when newest', () => {
      const out = cleanSortParams({ sort: 'newest', price_min: '100' });
      expect(out.sort).toBeUndefined();
      expect(out.price_min).toBe('100');
    });

    it('excludes dir when asc', () => {
      const out = cleanSortParams({ sort: 'price', dir: 'asc' });
      expect(out.dir).toBeUndefined();
    });

    it('includes sort when not newest', () => {
      const out = cleanSortParams({ sort: 'price' });
      expect(out.sort).toBe('price');
    });

    it('excludes empty values', () => {
      const out = cleanSortParams({ sort: '', a: 'x', b: '  ' });
      expect(out.sort).toBeUndefined();
      expect(out.a).toBe('x');
      expect(out.b).toBeUndefined();
    });
  });

  describe('cleanViewParams', () => {
    it('excludes view when switching to grid', () => {
      const out = cleanViewParams({ view: 'list', sort: 'price' }, 'grid');
      expect(out.view).toBeUndefined();
      expect(out.sort).toBe('price');
    });

    it('adds view=list when switching to list', () => {
      const out = cleanViewParams({ sort: 'price' }, 'list');
      expect(out.view).toBe('list');
      expect(out.sort).toBe('price');
    });

    it('excludes empty values', () => {
      const out = cleanViewParams({ a: '', b: 'x' }, 'grid');
      expect(out.a).toBeUndefined();
      expect(out.b).toBe('x');
    });
  });
});
