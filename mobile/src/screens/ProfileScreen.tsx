import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  Image,
  StyleSheet,
  TouchableOpacity,
  FlatList,
  ActivityIndicator,
  Alert,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import * as ImagePicker from 'expo-image-picker';
import { useAuth } from '../context/AuthContext';
import { colors } from '../theme/colors';
import { api, getFullImageUrl } from '../services/api';
import { Post } from '../types';
import { PostCard } from '../components/PostCard';

export const ProfileScreen = ({ navigation }: any) => {
  const { user, logout, refreshProfile } = useAuth();
  const [posts, setPosts] = useState<Post[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [isUploadingPhoto, setIsUploadingPhoto] = useState(false);

  const fetchUserPosts = async () => {
    if (!user) return;
    try {
      const res = await api.get(`/users/${user.username}/posts`);
      if (res.data?.success) {
        setPosts(res.data.data);
      }
    } catch (e) {
      console.warn('Error loading user posts:', e);
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    fetchUserPosts();
  }, [user]);

  const handleChangeProfilePic = async () => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) {
      Alert.alert('Permission Denied', 'Permission to access photos is needed.');
      return;
    }

    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsEditing: true,
      aspect: [1, 1],
      quality: 0.8,
      base64: true,
    });

    if (!result.canceled && result.assets && result.assets[0]) {
      const asset = result.assets[0];
      setIsUploadingPhoto(true);
      try {
        const base64Data = asset.base64
          ? (asset.base64.startsWith('data:') ? asset.base64 : `data:image/jpeg;base64,${asset.base64}`)
          : null;

        const res = await api.post('/users/profile/picture', {
          image_base64: base64Data,
        });

        if (res.data?.success) {
          Alert.alert('Success', 'Profile picture updated successfully!');
          await refreshProfile();
        } else {
          Alert.alert('Notice', res.data?.message || 'Could not update picture');
        }
      } catch (e: any) {
        Alert.alert('Error', e.response?.data?.message || 'Upload failed');
      } finally {
        setIsUploadingPhoto(false);
      }
    }
  };

  const renderHeader = () => (
    <View style={styles.profileHeader}>
      {/* Banner */}
      <View style={styles.banner} />

      {/* Avatar & Main Meta */}
      <View style={styles.avatarRow}>
        <TouchableOpacity
          testID="profile-avatar"
          accessibilityRole="button"
          accessibilityLabel="Change profile picture"
          style={styles.avatarWrap}
          onPress={handleChangeProfilePic}
          disabled={isUploadingPhoto}
        >
          <Image
            source={{ uri: getFullImageUrl(user?.profile_pic) }}
            style={styles.avatar}
          />
          <View style={styles.cameraBadge}>
            {isUploadingPhoto ? (
              <ActivityIndicator size="small" color="#ffffff" />
            ) : (
              <Ionicons name="camera" size={16} color="#ffffff" />
            )}
          </View>
        </TouchableOpacity>

        <View style={styles.topActions}>
          <TouchableOpacity
            testID="profile-settings"
            accessibilityRole="button"
            accessibilityLabel="Settings"
            style={styles.actionIconButton}
            onPress={() => navigation.navigate('Settings')}
          >
            <Ionicons name="settings-outline" size={20} color={colors.text} />
          </TouchableOpacity>
          <TouchableOpacity
            testID="profile-logout"
            accessibilityRole="button"
            accessibilityLabel="Log out"
            style={styles.logoutBtn}
            onPress={logout}
          >
            <Ionicons name="log-out-outline" size={18} color="#ef4444" />
          </TouchableOpacity>
        </View>
      </View>

      <Text style={styles.fullName} testID="profile-full-name">{user?.first_name} {user?.last_name}</Text>
      <Text style={styles.handle} testID="profile-handle">@{user?.username}</Text>

      {/* Stats Chips */}
      <View style={styles.statsContainer}>
        <View style={styles.statBox}>
          <Text style={styles.statNumber} testID="profile-stat-posts">{user?.num_posts ?? 0}</Text>
          <Text style={styles.statLabel}>POSTS</Text>
        </View>
        <View style={styles.statBox}>
          <Text style={styles.statNumber} testID="profile-stat-likes">{user?.num_likes ?? 0}</Text>
          <Text style={styles.statLabel}>LIKES</Text>
        </View>
        <TouchableOpacity
          style={styles.statBox}
          onPress={() => navigation.navigate('Friends')}
        >
          <Text style={styles.statNumber} testID="profile-stat-friends">{user?.friends_count ?? 0}</Text>
          <Text style={styles.statLabel}>FRIENDS</Text>
        </TouchableOpacity>
      </View>

      {/* Navigation Quick Links (1:1 Web features) */}
      <View style={styles.quickLinksRow}>
        <TouchableOpacity
          style={styles.quickLinkBtn}
          onPress={() => navigation.navigate('Friends')}
        >
          <Ionicons name="people-outline" size={18} color={colors.primary} />
          <Text style={styles.quickLinkText}>Friends</Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.quickLinkBtn}
          onPress={() => navigation.navigate('SavedPosts')}
        >
          <Ionicons name="bookmark-outline" size={18} color="#a855f7" />
          <Text style={styles.quickLinkText}>Saved</Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.quickLinkBtn}
          onPress={() => navigation.navigate('Notifications')}
        >
          <Ionicons name="notifications-outline" size={18} color="#f59e0b" />
          <Text style={styles.quickLinkText}>Alerts</Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.quickLinkBtn}
          onPress={() => navigation.navigate('Settings')}
        >
          <Ionicons name="cog-outline" size={18} color={colors.textMuted} />
          <Text style={styles.quickLinkText}>Settings</Text>
        </TouchableOpacity>
      </View>

      <Text style={styles.wallTitle}>Timeline Posts</Text>
    </View>
  );

  return (
    <View style={styles.container}>
      <FlatList
        data={posts}
        keyExtractor={(item) => item.id.toString()}
        ListHeaderComponent={renderHeader}
        renderItem={({ item }) => (
          <PostCard
            post={item}
            onPress={() => navigation.navigate('PostDetail', { postId: item.id })}
          />
        )}
        contentContainerStyle={{ paddingBottom: 24 }}
        ListEmptyComponent={
          !isLoading ? (
            <View style={styles.empty}>
              <Text style={styles.emptyText}>You haven't posted anything yet.</Text>
            </View>
          ) : undefined
        }
      />
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: colors.background,
  },
  profileHeader: {
    backgroundColor: colors.cardBackground,
    marginBottom: 16,
    borderBottomWidth: 1,
    borderBottomColor: colors.borderSubtle,
  },
  banner: {
    height: 110,
    backgroundColor: colors.primaryGradientEnd,
  },
  avatarRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-end',
    paddingHorizontal: 20,
    marginTop: -45,
    marginBottom: 10,
  },
  avatarWrap: {
    position: 'relative',
  },
  avatar: {
    width: 90,
    height: 90,
    borderRadius: 45,
    borderWidth: 4,
    borderColor: colors.cardBackground,
    backgroundColor: colors.borderSubtle,
  },
  cameraBadge: {
    position: 'absolute',
    bottom: 2,
    right: 2,
    backgroundColor: colors.primary,
    width: 28,
    height: 28,
    borderRadius: 14,
    justifyContent: 'center',
    alignItems: 'center',
    borderWidth: 2,
    borderColor: colors.cardBackground,
  },
  topActions: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    marginBottom: 8,
  },
  actionIconButton: {
    backgroundColor: colors.inputBackground,
    padding: 8,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  logoutBtn: {
    backgroundColor: 'rgba(239, 68, 68, 0.1)',
    padding: 8,
    borderRadius: 10,
  },
  fullName: {
    color: colors.text,
    fontSize: 20,
    fontWeight: '800',
    paddingHorizontal: 20,
  },
  handle: {
    color: colors.textMuted,
    fontSize: 14,
    paddingHorizontal: 20,
    marginTop: 2,
  },
  statsContainer: {
    flexDirection: 'row',
    marginTop: 16,
    paddingHorizontal: 20,
    gap: 12,
  },
  statBox: {
    flex: 1,
    backgroundColor: colors.inputBackground,
    paddingVertical: 12,
    borderRadius: 12,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  statNumber: {
    color: colors.primary,
    fontSize: 18,
    fontWeight: '800',
  },
  statLabel: {
    color: colors.textLight,
    fontSize: 11,
    fontWeight: '700',
    marginTop: 2,
  },
  quickLinksRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingHorizontal: 20,
    marginTop: 16,
    marginBottom: 16,
    gap: 8,
  },
  quickLinkBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: colors.inputBackground,
    paddingVertical: 10,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
    gap: 6,
  },
  quickLinkText: {
    color: colors.text,
    fontSize: 12,
    fontWeight: '600',
  },
  wallTitle: {
    color: colors.text,
    fontSize: 16,
    fontWeight: '700',
    paddingHorizontal: 20,
    paddingVertical: 14,
    borderTopWidth: 1,
    borderTopColor: colors.borderSubtle,
  },
  empty: {
    padding: 40,
    alignItems: 'center',
  },
  emptyText: {
    color: colors.textMuted,
    fontSize: 14,
  },
});
