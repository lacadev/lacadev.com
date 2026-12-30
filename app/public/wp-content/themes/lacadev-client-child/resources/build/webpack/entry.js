/**
 * The internal dependencies.
 */
const utils = require('../lib/utils');
const path = require('path');

// Trỏ trực tiếp source scripts về parent theme
const parentSrc    = path.resolve(__dirname, '../../../../lacadev-client/resources/scripts');
const parentStyles = path.resolve(__dirname, '../../../../lacadev-client/resources/styles');
const childSrc     = path.resolve(__dirname, '../../scripts');

const isParentTarget = process.env.LACA_BUILD_TARGET === 'parent';

const parentEntries = {
  'theme': path.join(parentSrc, 'theme/index.js'),
  'admin': path.join(parentSrc, 'admin/index.js'),
  'login': path.join(parentSrc, 'login/index.js'),
  'editor': path.join(parentSrc, 'editor/index.js'),
  'laca-seo': [
    path.join(parentSrc, 'admin/laca-seo/index.js'),
    path.join(parentStyles, 'admin/laca-seo/index.scss'),
  ],
  'laca-seo-editor': [
    path.join(parentSrc, 'admin/laca-seo/editor.js'),
    path.join(parentStyles, 'admin/laca-seo/editor.scss'),
  ],
};

const childEntries = {
  // Child theme: chỉ build SCSS override + custom JS của site con.
  // Toàn bộ asset của parent (theme, admin, login, editor, laca-seo*) đã được build vào lacadev-client/dist/.
  'child': [
    utils.srcStylesPath('child.scss'),
    path.join(childSrc, 'theme/index.js'),
  ],
};

module.exports = isParentTarget ? parentEntries : childEntries;
